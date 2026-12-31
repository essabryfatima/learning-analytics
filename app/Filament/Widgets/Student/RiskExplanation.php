<?php

namespace App\Filament\Widgets\Student;

use App\Models\Student;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Livewire\Attributes\Locked;

class RiskExplanation extends Widget
{
    use InteractsWithPageFilters;

    protected static string $view = 'filament.widgets.risk-explanation';

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    #[Locked]
    public ?Student $record = null;

    protected function getViewData(): array
    {
        $service = app(AnalyticsService::class);
        $analysis = $service->analyse(auth()->user(), AnalyticsFilters::fromArray(
            ['student_id' => $this->record->id, 'school_class_id' => null] + ($this->filters ?? []),
        ))->get($this->record->id);

        return ['risk' => $analysis?->risk, 'config' => $service->config()];
    }
}
