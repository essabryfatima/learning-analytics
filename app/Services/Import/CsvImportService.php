<?php

namespace App\Services\Import;

use App\Enums\ImportStatus;
use App\Enums\ImportType;
use App\Models\ImportBatch;
use App\Models\Student;
use App\Models\User;
use App\Services\Analytics\AnalyticsService;
use App\Services\Risk\RiskEvaluationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Import d'un fichier : contrôle de chaque ligne, enregistrement des lignes valides,
 * journal des rejets, puis réévaluation du risque des classes concernées.
 */
class CsvImportService
{
    public function __construct(
        private readonly CsvFileReader $reader,
        private readonly RiskEvaluationService $evaluation,
        private readonly AnalyticsService $analytics,
    ) {}

    /** @return class-string<RowImporter> */
    public static function importerClass(ImportType $type): string
    {
        return match ($type) {
            ImportType::Students => StudentImporter::class,
            ImportType::Grades => GradeImporter::class,
            ImportType::Absences => AbsenceImporter::class,
            ImportType::Logins => LoginImporter::class,
        };
    }

    /** @param  bool  $dryRun  contrôle complet sans rien enregistrer d'autre que le compte rendu */
    public function import(User $user, ImportType $type, string $path, string $originalName, bool $dryRun = false, bool $evaluate = true): ImportBatch
    {
        if ($type->responsableOnly() && ! $user->isResponsable()) {
            throw new AuthorizationException('Seul un responsable peut importer ce type de données.');
        }

        $batch = ImportBatch::query()->create([
            'type' => $type,
            'original_name' => mb_substr($originalName, 0, 255),
            'user_id' => $user->id,
            'status' => ImportStatus::Failed,
        ]);

        try {
            $rows = $this->reader->read($path);
            $importerClass = self::importerClass($type);
            $this->checkColumns($importerClass, $rows);

            $importer = new $importerClass($user, new ImportDirectory);
            [$valid, $errors] = $this->validate($importer, $rows);
            [$created, $studentIds] = $this->store($importer, $valid, $batch, $dryRun);
        } catch (ImportFileException $e) {
            $batch->update(['message' => $e->getMessage()]);

            return $batch;
        } catch (Throwable $e) {
            // Le détail technique va dans les journaux, pas à l'écran.
            report($e);
            $batch->update(['message' => "Une erreur inattendue a interrompu l'import. Aucune ligne n'a été enregistrée."]);

            return $batch;
        }

        foreach (array_chunk($errors, 500) as $chunk) {
            DB::table('import_errors')->insert(array_map(fn (array $e) => $e + ['import_batch_id' => $batch->id], $chunk));
        }

        $failed = count($rows) - count($valid);

        $batch->update([
            'total_rows' => count($rows),
            'created_rows' => $created,
            'updated_rows' => count($valid) - $created,
            'failed_rows' => $failed,
            'status' => match (true) {
                $dryRun => ImportStatus::Simulated,
                $valid === [] => ImportStatus::Failed,
                $failed > 0 => ImportStatus::Partial,
                default => ImportStatus::Completed,
            },
            'message' => match (true) {
                $dryRun => "Simulation : aucune donnée n'a été enregistrée.",
                $valid === [] => 'Aucune ligne valide.',
                default => null,
            },
        ]);

        $this->analytics->flush();

        if (! $dryRun && $evaluate && $studentIds !== []) {
            $classIds = Student::query()->whereIn('id', $studentIds)->distinct()->pluck('school_class_id')->all();
            $this->evaluation->evaluate(classIds: $classIds);
        }

        return $batch;
    }

    /** @param  class-string<RowImporter>  $importerClass */
    private function checkColumns(string $importerClass, array $rows): void
    {
        $required = array_keys(array_filter($importerClass::columns()));
        $missing = array_diff($required, array_map('strval', array_keys(reset($rows))));

        if ($missing !== []) {
            throw new ImportFileException('Colonnes manquantes : '.implode(', ', $missing)
                .'. Colonnes attendues : '.implode(', ', array_keys($importerClass::columns())).'.');
        }
    }

    /** @return array{0: list<array>, 1: list<array>} lignes valides, erreurs */
    private function validate(RowImporter $importer, array $rows): array
    {
        $valid = $errors = $seen = [];

        foreach ($rows as $number => $row) {
            $parser = new RowParser($row);
            $attributes = $importer->map($parser);

            if ($parser->errors() === []) {
                $key = mb_strtolower(implode('|', array_intersect_key($attributes, array_flip($importer->uniqueBy()))));

                if (isset($seen[$key])) {
                    $parser->fail(null, "Doublon de la ligne {$seen[$key]}.");
                } else {
                    $seen[$key] = $number;
                    $valid[] = $attributes;
                }
            }

            foreach ($parser->errors() as $error) {
                $errors[] = ['row_number' => $number] + $error;
            }
        }

        return [$valid, $errors];
    }

    /**
     * La simulation exécute les mêmes requêtes puis annule la transaction :
     * les compteurs annoncés sont donc exacts.
     *
     * @return array{0: int, 1: list<int>} nombre de créations, étudiants concernés
     */
    private function store(RowImporter $importer, array $valid, ImportBatch $batch, bool $dryRun): array
    {
        if ($valid === []) {
            return [0, []];
        }

        $table = $importer->table();
        $now = now();
        $extra = ['created_at' => $now, 'updated_at' => $now]
            + ($importer->tracksBatch() ? ['import_batch_id' => $batch->id] : []);
        $updatable = array_values(array_diff(
            array_keys($valid[0] + $extra),
            [...$importer->uniqueBy(), 'created_at'],
        ));

        DB::beginTransaction();

        try {
            $before = DB::table($table)->count();

            foreach (array_chunk($valid, 500) as $chunk) {
                DB::table($table)->upsert(array_map(fn (array $row) => $row + $extra, $chunk), $importer->uniqueBy(), $updatable);
            }

            $created = DB::table($table)->count() - $before;
            $studentIds = $table === 'students'
                ? DB::table('students')->whereIn('student_number', array_column($valid, 'student_number'))->pluck('id')->all()
                : array_values(array_unique(array_column($valid, 'student_id')));

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        return [$created, $studentIds];
    }
}
