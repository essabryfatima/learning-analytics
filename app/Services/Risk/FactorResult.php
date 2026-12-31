<?php

namespace App\Services\Risk;

use App\Enums\RiskFactor;

/** Part d'un facteur dans le score. Les seuils appliqués sont conservés avec le résultat. */
final readonly class FactorResult
{
    public function __construct(
        public RiskFactor $factor,
        public int|float|null $value,
        public int $weight,
        public float $start,
        public float $critical,
        public ?float $severity,
        public ?float $contribution,
        public ?string $recommendation,
    ) {}

    public function isMeasured(): bool
    {
        return $this->severity !== null;
    }

    public function isTriggered(): bool
    {
        return $this->severity > 0;
    }

    public function toArray(): array
    {
        return ['factor' => $this->factor->value] + get_object_vars($this);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            RiskFactor::from($data['factor']),
            $data['value'],
            (int) $data['weight'],
            (float) $data['start'],
            (float) $data['critical'],
            $data['severity'],
            $data['contribution'],
            $data['recommendation'],
        );
    }
}
