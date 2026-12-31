<?php

namespace App\Services\Risk;

use App\Enums\RiskLevel;

final readonly class RiskResult
{
    /** @param  list<FactorResult>  $factors  du plus au moins contributif */
    public function __construct(
        public ?float $score,
        public ?RiskLevel $level,
        public float $coverage,
        public array $factors,
        public bool $raisedByVigilance = false,
    ) {}

    /** @return list<FactorResult> */
    public function triggeredFactors(): array
    {
        return array_values(array_filter($this->factors, fn (FactorResult $f) => $f->isTriggered()));
    }

    /** Phrase courte expliquant le classement. */
    public function explanation(): string
    {
        if ($this->level === null) {
            return 'Données insuffisantes pour évaluer le risque.';
        }

        $triggered = array_slice($this->triggeredFactors(), 0, 3);

        if ($triggered === []) {
            return 'Aucun seuil de risque franchi.';
        }

        return implode(' · ', array_map(
            fn (FactorResult $f) => $f->factor->getLabel().' : '.$f->factor->format($f->value),
            $triggered,
        ));
    }
}
