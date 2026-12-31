<?php

namespace App\Services\Analytics;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Risk\RiskConfiguration;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Séries hebdomadaires des graphiques. Les semaines sont des blocs de 7 jours comptés à
 * rebours depuis la fin de la période : la dernière est toujours complète, ce qui évite de
 * montrer une fausse chute sur la semaine en cours.
 */
class TrendSeriesService
{
    /**
     * @param  Collection<int, Student>  $students
     * @return list<AnalysisContext>
     */
    public function weeks(Collection $students, AnalysisContext $context): array
    {
        $classes = SchoolClass::query()->findMany($students->pluck('school_class_id')->unique()->all());

        if ($classes->isEmpty()) {
            return [];
        }

        $period = $context->clippedTo(
            CarbonImmutable::parse($classes->min('starts_on')),
            CarbonImmutable::parse($classes->max('ends_on')),
        );
        $weeks = [];

        for ($end = $period?->to; $end !== null && $end->subDays(6)->gte($period->from); $end = $end->subDays(7)) {
            $weeks[] = new AnalysisContext($end->subDays(6), $end, $context->moduleId);
        }

        return array_reverse($weeks);
    }

    /** @param  list<AnalysisContext>  $weeks */
    public function labels(array $weeks): array
    {
        return array_map(fn (AnalysisContext $w) => $w->from->translatedFormat('j M'), $weeks);
    }

    /** Moyenne des notes de chaque semaine, pondérée par leur coefficient. */
    public function averages(array $studentIds, array $weeks): array
    {
        if ($weeks === []) {
            return [];
        }

        $rows = DB::table('grades')
            ->selectRaw('graded_on as day, SUM(score * coefficient) as points, SUM(coefficient) as weight')
            ->whereIn('student_id', $studentIds)
            ->whereBetween('graded_on', $this->bounds($weeks))
            ->when($weeks[0]->moduleId, fn ($q, $id) => $q->where('module_id', $id))
            ->groupBy('graded_on')->get();

        return $this->perWeek($weeks, $rows, fn (Collection $r) => $r->sum('weight') > 0
            ? round($r->sum('points') / $r->sum('weight'), 2) : null);
    }

    /** Taux d'assiduité hebdomadaire du groupe (%), ou null si aucune absence n'a été importée. */
    public function attendance(Collection $students, array $weeks, RiskConfiguration $config): array
    {
        if ($weeks === []) {
            return [];
        }

        $rows = DB::table('absences')
            ->selectRaw('absent_on as day, SUM(hours) as hours')
            ->whereIn('student_id', $students->pluck('id')->all())
            ->whereBetween('absent_on', $this->bounds($weeks))
            ->when($weeks[0]->moduleId, fn ($q, $id) => $q->where('module_id', $id))
            ->when(! $config->countJustifiedAbsences, fn ($q) => $q->where('is_justified', false))
            ->groupBy('absent_on')->get();

        $sizes = $students->countBy('school_class_id');
        $classes = SchoolClass::query()->with('teachings')->findMany($sizes->keys()->all());
        $known = DB::table('absences')->join('students', 'students.id', '=', 'absences.student_id')
            ->whereIn('school_class_id', $sizes->keys()->all())
            ->whereBetween('absent_on', $this->bounds($weeks))->exists();

        if (! $known) {
            return [];
        }

        $calculator = app(IndicatorCalculator::class);

        return array_map(function (AnalysisContext $week, float $absent) use ($classes, $sizes, $calculator) {
            $planned = $classes->sum(function (SchoolClass $class) use ($week, $sizes, $calculator) {
                $period = $week->clippedTo(CarbonImmutable::parse($class->starts_on), CarbonImmutable::parse($class->ends_on));

                return $period ? $calculator->plannedHours($class, $period) * $sizes[$class->id] : 0;
            });

            return $planned > 0 ? round(100 * max(0, 1 - $absent / $planned), 1) : null;
        }, $weeks, $this->perWeek($weeks, $rows, fn (Collection $r) => (float) $r->sum('hours')));
    }

    /** Heures d'absence d'un étudiant, justifiées ou non. */
    public function absentHours(int $studentId, array $weeks, bool $justified): array
    {
        if ($weeks === []) {
            return [];
        }

        $rows = DB::table('absences')
            ->selectRaw('absent_on as day, hours')
            ->where('student_id', $studentId)
            ->where('is_justified', $justified)
            ->whereBetween('absent_on', $this->bounds($weeks))
            ->when($weeks[0]->moduleId, fn ($q, $id) => $q->where('module_id', $id))
            ->get();

        return $this->perWeek($weeks, $rows, fn (Collection $r) => (float) $r->sum('hours'));
    }

    /** Nombre moyen de connexions par étudiant et par semaine. */
    public function logins(array $studentIds, array $weeks): array
    {
        if ($weeks === [] || $studentIds === []) {
            return [];
        }

        [$from, $to] = [$weeks[0]->from, end($weeks)->to];
        $rows = DB::table('platform_logins')
            ->selectRaw('DATE(logged_in_at) as day, COUNT(*) as total')
            ->whereIn('student_id', $studentIds)
            ->where('logged_in_at', '>=', $from)->where('logged_in_at', '<', $to->addDay())
            ->groupBy('day')->get();

        return $this->perWeek($weeks, $rows, fn (Collection $r) => round($r->sum('total') / count($studentIds), 2));
    }

    /** @return array{0: string, 1: string} */
    private function bounds(array $weeks): array
    {
        return [$weeks[0]->from->toDateString(), end($weeks)->to->toDateString()];
    }

    private function perWeek(array $weeks, Collection $rows, callable $reduce): array
    {
        return array_map(fn (AnalysisContext $week) => $reduce(
            $rows->whereBetween('day', [$week->from->toDateString(), $week->to->toDateString()]),
        ), $weeks);
    }
}
