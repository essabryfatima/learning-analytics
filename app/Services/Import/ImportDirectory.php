<?php

namespace App\Services\Import;

use App\Models\Module;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teaching;
use App\Models\User;
use Carbon\CarbonImmutable;

/** Référentiel chargé une seule fois en mémoire pour contrôler les lignes sans requête par ligne. */
class ImportDirectory
{
    /** @var array<string, Student> */
    public readonly array $students;

    /** @var array<string, int> */
    public readonly array $modules;

    /** @var array<string, SchoolClass> */
    public readonly array $classes;

    /** @var array<int, SchoolClass> */
    private array $classesById = [];

    /** @var array<string, ?int> "classe-module" => enseignant */
    private array $teachings = [];

    public function __construct()
    {
        $this->students = Student::query()->get()->keyBy(fn (Student $s) => mb_strtoupper($s->student_number))->all();
        $this->modules = Module::query()->get()
            ->mapWithKeys(fn (Module $m) => [mb_strtoupper($m->code) => $m->id])->all();
        $this->classes = SchoolClass::query()->get()->keyBy(fn (SchoolClass $c) => mb_strtoupper($c->code))->all();

        foreach ($this->classes as $class) {
            $this->classesById[$class->id] = $class;
        }

        foreach (Teaching::query()->get() as $teaching) {
            $this->teachings["{$teaching->school_class_id}-{$teaching->module_id}"] = $teaching->teacher_id;
        }
    }

    public function student(RowParser $row): ?Student
    {
        $number = $row->text('matricule', 30);

        return $number === null
            ? null
            : $this->students[mb_strtoupper($number)] ?? $row->fail('matricule', 'Aucun étudiant avec ce matricule.');
    }

    /** Vérifie le module, son lien avec la classe et le droit de l'enseignant. */
    public function module(RowParser $row, ?Student $student, User $user): ?int
    {
        $code = $row->text('module', 30);

        if ($code === null) {
            return null;
        }

        $id = $this->modules[mb_strtoupper($code)] ?? null;

        if ($id === null) {
            return $row->fail('module', 'Aucun module avec ce code.');
        }

        if ($student === null) {
            return $id;
        }

        $key = "{$student->school_class_id}-{$id}";

        if (! array_key_exists($key, $this->teachings)) {
            return $row->fail('module', "Ce module n'est pas enseigné dans la classe de l'étudiant.");
        }

        if (! $user->isResponsable() && $this->teachings[$key] !== $user->id) {
            return $row->fail('module', "Vous n'enseignez pas ce module dans la classe de l'étudiant.");
        }

        return $id;
    }

    /** Hors des dates de la classe, une donnée ne serait jamais prise en compte dans les calculs. */
    public function checkPeriod(RowParser $row, string $column, ?CarbonImmutable $date, ?Student $student): void
    {
        if ($date === null || $student === null) {
            return;
        }

        $class = $this->classesById[$student->school_class_id];

        if ($date->startOfDay()->lt($class->starts_on) || $date->startOfDay()->gt($class->ends_on)) {
            $row->fail($column, "Date hors de la période de la classe {$class->code} ({$class->starts_on->format('d/m/Y')} – {$class->ends_on->format('d/m/Y')}).");
        }
    }
}
