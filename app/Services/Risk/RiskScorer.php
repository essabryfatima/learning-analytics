<?php

namespace App\Services\Risk;

use App\Enums\RiskLevel;
use App\Services\Analytics\StudentIndicators;

/**
 * Score = Σ(poids × gravité) / Σ poids, sur les facteurs actifs et mesurables.
 * Classe sans accès à la base : mêmes entrées, même résultat.
 */
class RiskScorer
{
    /** Part minimale (%) des poids devant être mesurable pour classer un étudiant. */
    public const MIN_COVERAGE = 50;

    public function score(StudentIndicators $indicators, RiskConfiguration $config): RiskResult
    {
        $totalWeight = $measuredWeight = 0;
        $weightedSeverity = 0.0;
        $severities = [];

        foreach ($config->rules as $index => $rule) {
            $value = $indicators->value($rule->factor);
            $severities[$index] = $value === null ? null : $rule->severity($value);
            $totalWeight += $rule->weight;

            if ($value !== null) {
                $measuredWeight += $rule->weight;
                $weightedSeverity += $rule->weight * $severities[$index];
            }
        }

        $factors = [];

        foreach ($config->rules as $index => $rule) {
            $severity = $severities[$index];

            $factors[] = new FactorResult(
                factor: $rule->factor,
                value: $indicators->value($rule->factor),
                weight: $rule->weight,
                start: $rule->start,
                critical: $rule->critical,
                severity: $severity === null ? null : round($severity, 1),
                contribution: $severity === null ? null : round($rule->weight * $severity / $measuredWeight, 1),
                recommendation: match (true) {
                    $severity === null, $severity <= 0 => null,
                    $severity >= 100 => $rule->criticalRecommendation,
                    default => $rule->recommendation,
                },
            );
        }

        usort($factors, fn (FactorResult $a, FactorResult $b) => ($b->contribution ?? -1) <=> ($a->contribution ?? -1));

        $coverage = $totalWeight > 0 ? 100 * $measuredWeight / $totalWeight : 0.0;

        if ($measuredWeight === 0 || $coverage < self::MIN_COVERAGE) {
            return new RiskResult(null, null, round($coverage, 1), $factors);
        }

        $score = round($weightedSeverity / $measuredWeight, 1);
        $level = match (true) {
            $score >= $config->highThreshold => RiskLevel::High,
            $score >= $config->mediumThreshold => RiskLevel::Medium,
            default => RiskLevel::Low,
        };

        $raised = $config->vigilanceRule && $level === RiskLevel::Low && max(array_filter($severities, 'is_float')) >= 100;

        return new RiskResult($score, $raised ? RiskLevel::Medium : $level, round($coverage, 1), $factors, $raised);
    }
}
