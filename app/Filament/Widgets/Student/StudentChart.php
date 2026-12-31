<?php

namespace App\Filament\Widgets\Student;

use App\Filament\Widgets\AnalyticsChart;
use App\Models\Student;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\StudentAnalysis;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;

/** Graphique de la fiche étudiant ; compare si possible l'étudiant à sa classe. */
abstract class StudentChart extends AnalyticsChart
{
    #[Locked]
    public ?Student $record = null;

    protected function appliedFilters(): AnalyticsFilters
    {
        return AnalyticsFilters::fromArray(['student_id' => $this->record->id, 'school_class_id' => null] + ($this->filters ?? []));
    }

    /** @return Collection<int, StudentAnalysis> toute la classe, sur la même période */
    protected function classAnalyses(): Collection
    {
        return $this->analytics()->analyse(auth()->user(), AnalyticsFilters::fromArray(
            ['student_id' => null, 'school_class_id' => $this->record->school_class_id] + ($this->filters ?? []),
        ));
    }

    /** Colonnes de la légende : l'étudiant en couleur, la classe en gris de référence. */
    protected function studentAndClassColors(): array
    {
        return [self::SERIES[0], '#a1a1aa'];
    }
}
