<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\AtRiskStudents;
use App\Filament\Support\RiskColumns;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PriorityStudentsTable extends TableWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Étudiants prioritaires')
            ->description('Risque moyen ou élevé, du score le plus haut au plus bas')
            ->query(fn () => RiskColumns::query($this->atRisk()))
            ->defaultSort(fn (Builder $query) => RiskColumns::order($query, $this->atRisk()->keys()->all()))
            ->columns(RiskColumns::make(fn () => $this->atRisk()))
            ->actions([RiskColumns::viewAction()])
            ->headerActions([
                Action::make('all')->label('Voir toute la liste')->link()->url(AtRiskStudents::getUrl()),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Aucun étudiant à risque pour ces filtres')
            ->emptyStateIcon('heroicon-o-check-circle');
    }

    private function atRisk(): Collection
    {
        return app(AnalyticsService::class)
            ->analyse(auth()->user(), AnalyticsFilters::fromArray($this->filters))
            ->filter(fn ($a) => $a->risk->level?->isAtRisk());
    }
}
