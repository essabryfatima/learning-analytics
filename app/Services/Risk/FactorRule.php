<?php

namespace App\Services\Risk;

use App\Enums\RiskFactor;

final readonly class FactorRule
{
    public function __construct(
        public RiskFactor $factor,
        public int $weight,
        public float $start,
        public float $critical,
        public string $recommendation = '',
        public string $criticalRecommendation = '',
    ) {}

    /** Gravité de 0 (seuil de début non franchi) à 100 (seuil critique atteint). */
    public function severity(int|float $value): float
    {
        if ($this->start === $this->critical) {
            $reached = $this->factor->higherIsWorse() ? $value >= $this->critical : $value <= $this->critical;

            return $reached ? 100.0 : 0.0;
        }

        return 100 * min(1, max(0, ($value - $this->start) / ($this->critical - $this->start)));
    }
}
