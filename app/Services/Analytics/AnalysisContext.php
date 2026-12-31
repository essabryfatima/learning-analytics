<?php

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;

/** Période étudiée et module éventuel. Les deux bornes sont incluses. */
final readonly class AnalysisContext
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public ?int $moduleId = null,
    ) {}

    public static function window(CarbonImmutable $asOf, int $days, ?int $moduleId = null): self
    {
        $to = $asOf->startOfDay();

        return new self($to->subDays($days - 1), $to, $moduleId);
    }

    /** Restreint la période aux dates de la classe ; null si elles ne se recoupent pas. */
    public function clippedTo(CarbonImmutable $start, CarbonImmutable $end): ?self
    {
        $from = $this->from->max($start->startOfDay());
        $to = $this->to->min($end->startOfDay());

        return $from->gt($to) ? null : new self($from, $to, $this->moduleId);
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }
}
