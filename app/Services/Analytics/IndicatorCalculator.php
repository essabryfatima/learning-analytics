<?php

namespace App\Services\Analytics;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Risk\RiskConfiguration;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Calcule les indicateurs d'un lot d'étudiants avec un nombre constant de requêtes.
 * Les formules sont décrites dans docs/01-conception.md, section 4.2.
 */
class IndicatorCalculator
{
    private const TREND_MIN_GRADES = 3;

    /** Écart minimal en jours entre la première et la dernière note pour parler de tendance. */
    private const TREND_MIN_SPAN = 21;

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, StudentIndicators> indexé par identifiant d'étudiant
     */
    public function calculate(Collection $students, AnalysisContext $context, RiskConfiguration $config): array
    {
        if ($students->isEmpty()) {
            return [];
        }

        $ids = $students->modelKeys();
        $classIds = $students->pluck('school_class_id')->unique()->values()->all();
        $classes = SchoolClass::query()->with('teachings')->findMany($classIds)->keyBy('id');

        $periods = $classes->map(fn (SchoolClass $class) => $context->clippedTo(
            CarbonImmutable::parse($class->starts_on),
            CarbonImmutable::parse($class->ends_on),
        ));

        $grades = $this->grades($ids, $context);
        $absences = $this->absences($ids, $context, $config);
        $logins = $this->logins($ids, $context);

        $withAbsences = $this->classesHavingAbsences($classIds, $context);
        $withLogins = $this->classesHavingLogins($classIds, $context);

        $indicators = [];

        foreach ($students as $student) {
            $class = $classes[$student->school_class_id];
            $period = $periods[$class->id];

            if ($period === null) {
                $indicators[$student->id] = new StudentIndicators;

                continue;
            }

            $studentGrades = $this->within($grades->get($student->id), $period);
            $studentLogins = $this->within($logins->get($student->id), $period);
            $absentHours = (float) $this->within($absences->get($student->id), $period)->sum('hours');
            $plannedHours = $this->plannedHours($class, $period);

            // Sans aucune absence ou connexion importée pour la classe, la donnée est inconnue.
            $attendanceKnown = isset($withAbsences[$class->id]) && $plannedHours > 0;
            $loginsKnown = isset($withLogins[$class->id]);

            $indicators[$student->id] = new StudentIndicators(
                average: $this->round($this->weightedAverage($studentGrades)),
                attendance: $attendanceKnown
                    ? $this->round(100 * max(0, 1 - $absentHours / $plannedHours))
                    : null,
                loginRegularity: $loginsKnown
                    ? $this->round($this->regularity($studentLogins, $period, $config->minActiveDays))
                    : null,
                gradeTrend: $this->round($this->gradeTrend($studentGrades)),
                loginChange: $loginsKnown ? $this->round($this->loginChange($studentLogins, $period)) : null,
                inactivity: $loginsKnown ? $this->inactivity($studentLogins, $period) : null,
                gradesCount: $studentGrades->count(),
                absentHours: $absentHours,
                plannedHours: round($plannedHours, 1),
                loginsCount: (int) $studentLogins->sum('total'),
            );
        }

        return $indicators;
    }

    /** @param  Collection<int, object>  $grades */
    public function weightedAverage(Collection $grades): ?float
    {
        $sum = $weights = 0.0;

        foreach ($grades->groupBy('module_id') as $moduleGrades) {
            $coefficients = (float) $moduleGrades->sum('coefficient');

            if ($coefficients <= 0) {
                continue;
            }

            $moduleAverage = $moduleGrades->sum(fn ($g) => $g->score * $g->coefficient) / $coefficients;
            $moduleCoefficient = (float) $moduleGrades->first()->module_coefficient;
            $sum += $moduleAverage * $moduleCoefficient;
            $weights += $moduleCoefficient;
        }

        return $weights > 0 ? $sum / $weights : null;
    }

    public function plannedHours(SchoolClass $class, AnalysisContext $period): float
    {
        $classDays = $class->starts_on->diffInDays($class->ends_on) + 1;
        $hours = $class->teachings
            ->when($period->moduleId, fn (Collection $t) => $t->where('module_id', $period->moduleId))
            ->sum('planned_hours');

        return $hours * $period->days() / $classDays;
    }

    /** Les semaines sont comptées à rebours depuis la fin de la période. */
    private function regularity(Collection $logins, AnalysisContext $period, int $minActiveDays): ?float
    {
        $weeks = intdiv($period->days(), 7);

        if ($weeks === 0) {
            return null;
        }

        $activeDays = array_fill(0, $weeks, 0);

        foreach ($logins as $login) {
            $week = intdiv((int) CarbonImmutable::parse($login->day)->diffInDays($period->to), 7);

            if ($week < $weeks) {
                $activeDays[$week]++;
            }
        }

        $active = count(array_filter($activeDays, fn (int $days) => $days >= $minActiveDays));

        return 100 * $active / $weeks;
    }

    /** Points gagnés ou perdus en 30 jours, à module constant. */
    private function gradeTrend(Collection $grades): ?float
    {
        // Seuls les modules ayant plusieurs notes renseignent sur une évolution.
        $modules = $grades->groupBy('module_id')->filter(fn (Collection $g) => $g->pluck('day')->unique()->count() > 1);
        $used = $modules->flatten(1);

        if ($used->count() < self::TREND_MIN_GRADES) {
            return null;
        }

        $origin = CarbonImmutable::parse($used->min('day'));

        if ($origin->diffInDays(CarbonImmutable::parse($used->max('day'))) < self::TREND_MIN_SPAN) {
            return null;
        }

        $slope = Statistics::pooledSlope($modules->map(fn (Collection $module) => $module->map(fn ($g) => [
            $origin->diffInDays(CarbonImmutable::parse($g->day)),
            (float) $g->score,
        ])->values()->all()));

        return $slope === null ? null : $slope * 30;
    }

    private function loginChange(Collection $logins, AnalysisContext $period): ?float
    {
        $length = min(28, intdiv($period->days(), 2));

        if ($length < 7) {
            return null;
        }

        $recentStart = $period->to->subDays($length - 1)->toDateString();
        $previousStart = $period->to->subDays(2 * $length - 1)->toDateString();
        $recent = $logins->where('day', '>=', $recentStart)->sum('total');
        $previous = $logins->where('day', '>=', $previousStart)->where('day', '<', $recentStart)->sum('total');

        // Sans connexion antérieure, une variation relative n'a pas de sens.
        return $previous > 0 ? 100 * ($recent - $previous) / $previous : null;
    }

    private function inactivity(Collection $logins, AnalysisContext $period): int
    {
        $last = $logins->max('day');

        // Aucune connexion sur la période : inactif au moins depuis son début.
        return $last === null
            ? $period->days()
            : (int) CarbonImmutable::parse($last)->diffInDays($period->to);
    }

    private function grades(array $ids, AnalysisContext $context): Collection
    {
        return DB::table('grades')
            ->join('modules', 'modules.id', '=', 'grades.module_id')
            ->whereIn('student_id', $ids)
            ->whereBetween('graded_on', [$context->from->toDateString(), $context->to->toDateString()])
            ->when($context->moduleId, fn ($q, $id) => $q->where('module_id', $id))
            ->get(['student_id', 'module_id', 'score', 'grades.coefficient',
                'modules.coefficient as module_coefficient', 'graded_on as day'])
            ->groupBy('student_id');
    }

    private function absences(array $ids, AnalysisContext $context, RiskConfiguration $config): Collection
    {
        return DB::table('absences')
            ->whereIn('student_id', $ids)
            ->whereBetween('absent_on', [$context->from->toDateString(), $context->to->toDateString()])
            ->when($context->moduleId, fn ($q, $id) => $q->where('module_id', $id))
            ->when(! $config->countJustifiedAbsences, fn ($q) => $q->where('is_justified', false))
            ->get(['student_id', 'hours', 'absent_on as day'])
            ->groupBy('student_id');
    }

    /** Une ligne par étudiant et par jour de connexion. */
    private function logins(array $ids, AnalysisContext $context): Collection
    {
        return DB::table('platform_logins')
            ->selectRaw('student_id, DATE(logged_in_at) as day, COUNT(*) as total')
            ->whereIn('student_id', $ids)
            ->where('logged_in_at', '>=', $context->from)
            ->where('logged_in_at', '<', $context->to->addDay())
            ->groupBy('student_id', 'day')
            ->get()
            ->groupBy('student_id');
    }

    private function classesHavingAbsences(array $classIds, AnalysisContext $context): array
    {
        return DB::table('absences')
            ->join('students', 'students.id', '=', 'absences.student_id')
            ->whereIn('school_class_id', $classIds)
            ->whereBetween('absent_on', [$context->from->toDateString(), $context->to->toDateString()])
            ->distinct()->pluck('school_class_id', 'school_class_id')->all();
    }

    private function classesHavingLogins(array $classIds, AnalysisContext $context): array
    {
        return DB::table('platform_logins')
            ->join('students', 'students.id', '=', 'platform_logins.student_id')
            ->whereIn('school_class_id', $classIds)
            ->where('logged_in_at', '>=', $context->from)
            ->where('logged_in_at', '<', $context->to->addDay())
            ->distinct()->pluck('school_class_id', 'school_class_id')->all();
    }

    private function within(?Collection $rows, AnalysisContext $period): Collection
    {
        return ($rows ?? collect())->whereBetween('day', [
            $period->from->toDateString(),
            $period->to->toDateString(),
        ]);
    }

    private function round(?float $value): ?float
    {
        return $value === null ? null : round($value, 2);
    }
}
