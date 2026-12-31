<?php

namespace App\Services\Risk;

use App\Enums\RiskFactor;
use App\Models\RiskRule;
use App\Models\RiskSetting;

/**
 * Paramètres du score, indépendants de leur stockage : le même objet sert au calcul
 * réel (base) et à la simulation (formulaire non enregistré).
 */
final readonly class RiskConfiguration
{
    /** @param  list<FactorRule>  $rules  règles actives uniquement */
    public function __construct(
        public array $rules,
        public int $mediumThreshold = 35,
        public int $highThreshold = 60,
        public int $windowDays = 90,
        public int $minActiveDays = 2,
        public int $scoreJump = 15,
        public bool $countJustifiedAbsences = true,
        public bool $vigilanceRule = true,
    ) {}

    public static function fromDatabase(): self
    {
        return self::fromArrays(
            RiskSetting::current()->attributesToArray(),
            RiskRule::query()->orderBy('id')->get()->map->attributesToArray()->all(),
        );
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<array<string, mixed>>  $rules
     */
    public static function fromArrays(array $settings, array $rules): self
    {
        $active = [];

        foreach ($rules as $rule) {
            if ($rule['is_active'] && $rule['weight'] > 0) {
                $active[] = new FactorRule(
                    $rule['factor'] instanceof RiskFactor ? $rule['factor'] : RiskFactor::from($rule['factor']),
                    (int) $rule['weight'],
                    (float) $rule['start_threshold'],
                    (float) $rule['critical_threshold'],
                    $rule['recommendation'] ?? '',
                    $rule['critical_recommendation'] ?? '',
                );
            }
        }

        return new self(
            $active,
            (int) $settings['medium_threshold'],
            (int) $settings['high_threshold'],
            (int) $settings['window_days'],
            (int) $settings['min_active_days'],
            (int) $settings['score_jump'],
            (bool) $settings['count_justified_absences'],
            (bool) $settings['vigilance_rule'],
        );
    }
}
