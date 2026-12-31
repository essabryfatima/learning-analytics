<?php

namespace Tests\Feature;

use App\Enums\ImportStatus;
use App\Enums\ImportType;
use App\Models\Absence;
use App\Models\Grade;
use App\Models\ImportBatch;
use App\Models\Module;
use App\Models\PlatformLogin;
use App\Models\RiskAssessment;
use App\Models\Student;
use App\Models\User;
use App\Services\Import\CsvImportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuildsSchool;
use Tests\TestCase;

class CsvImportTest extends TestCase
{
    use BuildsSchool, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSchool();
    }

    private function import(ImportType $type, string $content, ?User $user = null, bool $dryRun = false): ImportBatch
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, $content);

        try {
            return app(CsvImportService::class)->import($user ?? $this->responsable, $type, $path, 'test.csv', $dryRun);
        } finally {
            unlink($path);
        }
    }

    public function test_french_csv_with_semicolons_commas_and_windows_encoding(): void
    {
        $csv = mb_convert_encoding("Matricule;Module;Évaluation;Note;Coefficient;Date\ns001;algo;Contrôle été;14,5;2;15/11/2026\n", 'Windows-1252', 'UTF-8');

        $batch = $this->import(ImportType::Grades, $csv);

        $this->assertSame(ImportStatus::Completed, $batch->status);
        $grade = Grade::query()->sole();
        $this->assertSame(14.5, $grade->score);
        $this->assertSame('Contrôle été', $grade->label);
        $this->assertSame('2026-11-15', $grade->graded_on->toDateString());
        $this->assertSame($batch->id, $grade->import_batch_id);
        $this->assertSame(1, RiskAssessment::query()->count());
    }

    public function test_invalid_rows_are_rejected_with_line_numbers_and_valid_rows_are_kept(): void
    {
        $batch = $this->import(ImportType::Grades, implode("\n", [
            'matricule,module,evaluation,note,date',
            'S001,ALGO,CC1,12,2026-11-15',
            'INCONNU,ALGO,CC1,12,2026-11-15',
            'S001,ALGO,CC2,25,2026-11-15',
            'S001,XXX,CC2,12,31/02/2026',
            '',
            'S001,ALGO,CC1,13,2026-11-16',
            'S001,ALGO,CC3,12,2026-12-25',
            'S001,ALGO,CC4,12,2025-01-10',
        ]));

        $this->assertSame(ImportStatus::Partial, $batch->status);
        $this->assertSame([7, 1, 0, 6], [$batch->total_rows, $batch->created_rows, $batch->updated_rows, $batch->failed_rows]);
        $this->assertSame([3, 4, 5, 5, 7, 8, 9], $batch->errors()->orderBy('row_number')->pluck('row_number')->all());
        $this->assertStringContainsString('Doublon de la ligne 2', $batch->errors()->firstWhere('row_number', 7)->message);
        $this->assertSame(12.0, Grade::query()->sole()->score);
    }

    public function test_reimport_updates_instead_of_duplicating(): void
    {
        $this->import(ImportType::Grades, "matricule;module;evaluation;note;date\nS001;ALGO;CC1;12;2026-11-15\n");
        $batch = $this->import(ImportType::Grades, "matricule;module;evaluation;note;date\nS001;ALGO;CC1;15;2026-11-15\n");

        $this->assertSame([0, 1], [$batch->created_rows, $batch->updated_rows]);
        $this->assertSame(15.0, Grade::query()->sole()->score);
    }

    public function test_dry_run_reports_counts_without_saving(): void
    {
        $batch = $this->import(ImportType::Absences, "matricule;module;date;heures;justifiee\nS001;ALGO;2026-11-15;2;oui\nS001;ALGO;2026-11-16;99;oui\n", dryRun: true);

        $this->assertSame(ImportStatus::Simulated, $batch->status);
        $this->assertSame([1, 1], [$batch->created_rows, $batch->failed_rows]);
        $this->assertSame(0, Absence::query()->count());
        $this->assertSame(0, RiskAssessment::query()->count());
    }

    public function test_absences_and_logins_are_imported(): void
    {
        $this->import(ImportType::Absences, "matricule;module;date;heures;justifiee\nS001;ALGO;15/11/2026;1,5;oui\n");
        $this->import(ImportType::Logins, "matricule;date_connexion;duree_minutes\nS001;15/11/2026 18:30;45\n");

        $this->assertTrue(Absence::query()->sole()->is_justified);
        $this->assertSame('2026-11-15 18:30:00', PlatformLogin::query()->sole()->logged_in_at->toDateTimeString());
    }

    public function test_unusable_files_fail_with_a_clear_message(): void
    {
        $this->assertStringContainsString('vide', $this->import(ImportType::Grades, '')->message);
        $this->assertStringContainsString('Colonnes manquantes : module, note', $this->import(ImportType::Grades, "matricule;evaluation;date\nS001;a;b\n")->message);
        $this->assertStringContainsString("n'est pas un CSV", $this->import(ImportType::Grades, "PK\3\4\0\0")->message);
        $this->assertStringContainsString('aucune ligne', $this->import(ImportType::Grades, "matricule;module;evaluation;note;date\n")->message);
    }

    public function test_teacher_can_only_import_grades_for_their_own_modules(): void
    {
        $other = Module::query()->create(['code' => 'BDD', 'name' => 'BDD', 'coefficient' => 1]);
        $this->class->teachings()->create(['module_id' => $other->id, 'planned_hours' => 50]);

        $batch = $this->import(ImportType::Grades, "matricule;module;evaluation;note;date\nS001;ALGO;CC1;12;2026-11-15\nS001;BDD;CC1;12;2026-11-15\n", $this->teacher);

        $this->assertSame([1, 1], [$batch->created_rows, $batch->failed_rows]);

        $this->expectException(AuthorizationException::class);
        $this->import(ImportType::Logins, 'x', $this->teacher);
    }

    public function test_student_import_never_overwrites_another_student_sharing_the_email(): void
    {
        $this->student->update(['email' => 'sara@example.com']);

        $batch = $this->import(ImportType::Students, implode("\n", [
            'matricule;nom;prenom;classe;email',
            'S900;Alami;Omar;INFO-1;SARA@example.com',
            '00123;Idrissi;Aya;info-1;aya@example.com',
            'S901;X;Y;NULLE;',
        ]));

        $this->assertSame([1, 2], [$batch->created_rows, $batch->failed_rows]);
        $this->assertSame('S001', $this->student->refresh()->student_number);
        $this->assertTrue(Student::query()->where('student_number', '00123')->exists());
    }
}
