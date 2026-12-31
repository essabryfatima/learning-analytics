<?php

namespace App\Services\Analytics;

use App\Enums\RiskFactor;
use App\Models\Student;
use App\Services\Risk\RiskResult;

final readonly class StudentAnalysis
{
    public function __construct(
        public Student $student,
        public StudentIndicators $indicators,
        public RiskResult $risk,
    ) {}

    /** Notes ou connexions en baisse au-delà du seuil paramétré. */
    public function hasNegativeTrend(): bool
    {
        foreach ($this->risk->triggeredFactors() as $factor) {
            if (in_array($factor->factor, [RiskFactor::GradeTrend, RiskFactor::LoginChange], true)) {
                return true;
            }
        }

        return false;
    }
}
