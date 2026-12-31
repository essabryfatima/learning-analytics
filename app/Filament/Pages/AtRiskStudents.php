<?php

namespace App\Filament\Pages;

use App\Enums\RiskLevel;
use App\Exports\RiskStudentsExport;
use App\Filament\Support\AnalyticsFilterFields;
use App\Filament\Support\ExportName;
use App\Filament\Support\RiskColumns;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\StudentAnalysis;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AtRiskStudents extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Étudiants à risque';

    protected static ?string $slug = 'etudiants-a-risque';

    protected static ?string $navigationGroup = 'Pilotage';

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.table';

    public function getSubheading(): string
    {
        return AnalyticsFilterFields::periodLabel($this->contextState());
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => RiskColumns::query($this->analyses()))
            ->defaultSort(fn (Builder $query) => RiskColumns::order($query, $this->analyses()->keys()->all()))
            ->columns(RiskColumns::make(fn () => $this->analyses()))
            ->actions([RiskColumns::viewAction()])
            ->filters([
                // Ce filtre choisit les données analysées ; la requête en tient déjà compte.
                Filter::make('context')
                    ->form([
                        Grid::make(['sm' => 2, 'lg' => 3])->schema([
                            Select::make('level')->label('Niveau')->live()
                                ->options(['a_risque' => 'Moyen et élevé', RiskLevel::High->value => 'Élevé', RiskLevel::Medium->value => 'Moyen', 'tous' => 'Tous les étudiants'])
                                ->default('a_risque')->selectablePlaceholder(false),
                            ...AnalyticsFilterFields::all(),
                        ]),
                    ])
                    ->columnSpanFull()
                    ->query(fn (Builder $query) => $query),
            ], layout: FiltersLayout::AboveContent)
            ->emptyStateHeading('Aucun étudiant pour ces filtres')
            ->emptyStateIcon('heroicon-o-check-circle');
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('xlsx')->label('Excel (.xlsx)')->action(fn () => $this->export('xlsx')),
                Action::make('csv')->label('CSV')->action(fn () => $this->export('csv')),
            ])->label('Exporter la liste')->icon('heroicon-m-arrow-down-tray')->button(),
        ];
    }

    private function export(string $extension): BinaryFileResponse
    {
        return Excel::download(
            new RiskStudentsExport($this->analyses(), decimalComma: $extension === 'csv'),
            ExportName::make('etudiants-a-risque', $extension),
            $extension === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX,
        );
    }

    private function contextState(): array
    {
        return $this->tableFilters['context'] ?? [];
    }

    /** @return Collection<int, StudentAnalysis> */
    private function analyses(): Collection
    {
        $state = $this->contextState();
        $level = $state['level'] ?? 'a_risque';

        return app(AnalyticsService::class)
            ->analyse(auth()->user(), AnalyticsFilters::fromArray($state))
            ->filter(fn (StudentAnalysis $a) => match ($level) {
                'tous' => true,
                RiskLevel::High->value, RiskLevel::Medium->value => $a->risk->level?->value === $level,
                default => (bool) $a->risk->level?->isAtRisk(),
            });
    }
}
