<?php

namespace App\Services\Analytics;

use App\Enums\RiskFactor;

/** Indicateurs d'un étudiant. Null signifie « non mesurable », jamais zéro. */
final readonly class StudentIndicators
{
    public function __construct(
        public ?float $average = null,
        public ?float $attendance = null,
        public ?float $loginRegularity = null,
        public ?float $gradeTrend = null,
        public ?float $loginChange = null,
        public ?int $inactivity = null,
        public int $gradesCount = 0,
        public float $absentHours = 0,
        public float $plannedHours = 0,
        public int $loginsCount = 0,
    ) {}

    public function value(RiskFactor $factor): int|float|null
    {
        return match ($factor) {
            RiskFactor::Average => $this->average,
            RiskFactor::Attendance => $this->attendance,
            RiskFactor::LoginRegularity => $this->loginRegularity,
            RiskFactor::GradeTrend => $this->gradeTrend,
            RiskFactor::LoginChange => $this->loginChange,
            RiskFactor::Inactivity => $this->inactivity,
        };
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
