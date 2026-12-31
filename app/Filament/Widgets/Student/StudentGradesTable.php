<?php

namespace App\Filament\Widgets\Student;

use App\Models\Grade;
use App\Models\Student;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Livewire\Attributes\Locked;

class StudentGradesTable extends TableWidget
{
    use InteractsWithPageFilters;

    #[Locked]
    public ?Student $record = null;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Notes')
            ->query(function () {
                $context = AnalyticsFilters::fromArray($this->filters)->context(app(AnalyticsService::class)->config()->windowDays);

                return Grade::query()->with('module')
                    ->where('student_id', $this->record->id)
                    ->whereBetween('graded_on', [$context->from->toDateString(), $context->to->toDateString()])
                    ->when($context->moduleId, fn ($q, $id) => $q->where('module_id', $id));
            })
            ->columns([
                TextColumn::make('graded_on')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('module.code')->label('Module'),
                TextColumn::make('label')->label('Évaluation'),
                TextColumn::make('score')->label('Note /20')->numeric(2, ',', ' ')->alignEnd()->sortable(),
            ])
            ->defaultSort('graded_on', 'desc')
            ->paginated([5, 10, 25])->defaultPaginationPageOption(5)
            ->emptyStateHeading('Aucune note sur la période');
    }
}
