<?php

namespace Tests;

use App\Models\Module;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RiskRuleSeeder;

/** Classe de 100 jours commencée il y a 70 jours, un module de 100 h : 1 h prévue par jour. */
trait BuildsSchool
{
    protected User $responsable;

    protected User $teacher;

    protected SchoolClass $class;

    protected Module $module;

    protected Student $student;

    protected function buildSchool(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00'));
        $this->seed(RiskRuleSeeder::class);

        $this->responsable = User::factory()->responsable()->create();
        $this->teacher = User::factory()->create();
        $this->module = Module::query()->create(['code' => 'ALGO', 'name' => 'Algorithmique', 'coefficient' => 2]);
        $this->class = $this->makeClass('INFO-1');
        $this->class->teachings()->create([
            'module_id' => $this->module->id, 'teacher_id' => $this->teacher->id, 'planned_hours' => 100,
        ]);
        $this->student = $this->makeStudent('S001', $this->class);
    }

    protected function makeClass(string $code): SchoolClass
    {
        return SchoolClass::query()->create([
            'code' => $code, 'name' => $code, 'academic_year' => '2026-2027',
            'starts_on' => today()->subDays(69), 'ends_on' => today()->addDays(30),
        ]);
    }

    protected function makeStudent(string $number, SchoolClass $class): Student
    {
        return Student::query()->create([
            'student_number' => $number, 'first_name' => 'Sara', 'last_name' => 'Test '.$number,
            'school_class_id' => $class->id,
        ]);
    }

    protected function grade(float $score, int $daysAgo, float $coefficient = 1, ?Student $student = null, ?Module $module = null): void
    {
        ($student ?? $this->student)->grades()->create([
            'module_id' => ($module ?? $this->module)->id, 'label' => "Éval {$daysAgo}",
            'score' => $score, 'coefficient' => $coefficient, 'graded_on' => today()->subDays($daysAgo),
        ]);
    }

    protected function absence(float $hours, int $daysAgo, bool $justified = false, ?Student $student = null): void
    {
        ($student ?? $this->student)->absences()->create([
            'module_id' => $this->module->id, 'absent_on' => today()->subDays($daysAgo),
            'hours' => $hours, 'is_justified' => $justified,
        ]);
    }

    protected function login(int $daysAgo, ?Student $student = null): void
    {
        ($student ?? $this->student)->logins()->create([
            'logged_in_at' => today()->subDays($daysAgo)->setTime(9, 0), 'duration_minutes' => 20,
        ]);
    }
}
