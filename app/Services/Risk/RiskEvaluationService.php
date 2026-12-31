<?php

namespace App\Services\Risk;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Models\RiskAlert;
use App\Models\RiskAssessment;
use App\Models\Student;
use App\Services\Analytics\AnalysisContext;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\IndicatorCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre une photographie datée du risque de chaque étudiant et déclenche les alertes.
 * Rejouer la même date met à jour l'évaluation sans créer de doublon.
 */
class RiskEvaluationService
{
    public function __construct(
        private readonly IndicatorCalculator $calculator,
        private readonly RiskScorer $scorer,
        private readonly AnalyticsService $analytics,
    ) {}

    /**
     * @param  list<int>|null  $classIds  toutes les classes si null
     * @return array{students: int, alerts: int}
     */
    public function evaluate(?CarbonImmutable $date = null, ?array $classIds = null): array
    {
        $date = ($date ?? CarbonImmutable::today())->startOfDay();
        $config = RiskConfiguration::fromDatabase();
        $context = AnalysisContext::window($date, $config->windowDays);
        $summary = ['students' => 0, 'alerts' => 0];

        Student::query()
            ->when($classIds !== null, fn ($q) => $q->whereIn('school_class_id', $classIds))
            ->whereHas('schoolClass', fn ($q) => $q->where('starts_on', '<=', $date->toDateString()))
            ->chunkById(200, function (Collection $students) use ($date, $config, $context, &$summary) {
                $indicators = $this->calculator->calculate($students, $context, $config);

                DB::transaction(function () use ($students, $indicators, $date, $config, &$summary) {
                    $previous = $this->previousAssessments($students->modelKeys(), $date);

                    foreach ($students as $student) {
                        $result = $this->scorer->score($indicators[$student->id], $config);

                        $assessment = RiskAssessment::query()->updateOrCreate(
                            ['student_id' => $student->id, 'assessed_on' => $date->toDateString()],
                            [
                                'score' => $result->score,
                                'level' => $result->level,
                                'coverage' => $result->coverage,
                                'indicators' => $indicators[$student->id]->toArray(),
                                'factors' => array_map(fn (FactorResult $f) => $f->toArray(), $result->factors),
                            ],
                        );

                        $summary['students']++;
                        $summary['alerts'] += (int) $this->syncAlert(
                            $assessment, $previous->get($student->id), $result, $config,
                        );
                    }
                });
            });

        $this->analytics->flush();

        return $summary;
    }

    /** @return bool vrai si une nouvelle alerte a été créée */
    private function syncAlert(RiskAssessment $assessment, ?RiskAssessment $previous, RiskResult $result, RiskConfiguration $config): bool
    {
        $type = $this->alertType($previous, $result, $config);

        if ($type === null) {
            // Une alerte déjà prise en charge fait partie de l'historique : on la conserve.
            RiskAlert::query()
                ->where('risk_assessment_id', $assessment->id)
                ->where('status', AlertStatus::New)
                ->delete();

            return false;
        }

        return RiskAlert::query()->updateOrCreate(['risk_assessment_id' => $assessment->id], [
            'student_id' => $assessment->student_id,
            'type' => $type,
            'previous_level' => $previous?->level,
            'level' => $result->level,
            'previous_score' => $previous?->score,
            'score' => $result->score,
            'message' => $result->explanation(),
            'raised_on' => $assessment->assessed_on,
        ])->wasRecentlyCreated;
    }

    private function alertType(?RiskAssessment $previous, RiskResult $result, RiskConfiguration $config): ?AlertType
    {
        if ($result->level === null) {
            return null;
        }

        if ($previous === null) {
            return $result->level->isAtRisk() ? AlertType::LevelUp : null;
        }

        return match (true) {
            $result->level->rank() > $previous->level->rank() => AlertType::LevelUp,
            $result->level->rank() < $previous->level->rank() => AlertType::LevelDown,
            $result->score - $previous->score >= $config->scoreJump => AlertType::ScoreJump,
            default => null,
        };
    }

    /** @return Collection<int, RiskAssessment> dernière évaluation classée avant la date */
    private function previousAssessments(array $ids, CarbonImmutable $date): Collection
    {
        $latest = RiskAssessment::query()
            ->selectRaw('student_id, MAX(assessed_on) as last_date')
            ->whereIn('student_id', $ids)
            ->whereNotNull('level')
            ->where('assessed_on', '<', $date->toDateString())
            ->groupBy('student_id');

        return RiskAssessment::query()
            ->joinSub($latest, 'latest', fn ($join) => $join
                ->on('latest.student_id', '=', 'risk_assessments.student_id')
                ->on('latest.last_date', '=', 'risk_assessments.assessed_on'))
            ->get('risk_assessments.*')
            ->keyBy('student_id');
    }
}
