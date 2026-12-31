<?php

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;
use Throwable;

/** Filtres communs au tableau de bord, à la liste des étudiants à risque et aux exports. */
final readonly class AnalyticsFilters
{
    public function __construct(
        public ?int $classId = null,
        public ?int $moduleId = null,
        public ?int $studentId = null,
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
    ) {}

    /** Tolère des valeurs mal formées : elles proviennent parfois de l'URL. */
    public static function fromArray(?array $data): self
    {
        $id = fn (string $key) => is_numeric($data[$key] ?? null) ? (int) $data[$key] : null;

        return new self(
            $id('school_class_id'),
            $id('module_id'),
            $id('student_id'),
            self::date($data['from'] ?? null),
            self::date($data['to'] ?? null),
        );
    }

    /** Sans dates choisies, la fenêtre glissante des règles de risque s'applique. */
    public function context(int $windowDays): AnalysisContext
    {
        $to = $this->to ?? CarbonImmutable::today();
        $from = $this->from ?? $to->subDays($windowDays - 1);

        return new AnalysisContext($from->min($to), $to->max($from), $this->moduleId);
    }

    public function key(): string
    {
        return md5(serialize([$this->classId, $this->moduleId, $this->studentId,
            $this->from?->toDateString(), $this->to?->toDateString()]));
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
