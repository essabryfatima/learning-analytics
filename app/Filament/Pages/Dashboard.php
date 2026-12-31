<?php

namespace App\Filament\Pages;

use App\Exports\FullReportExport;
use App\Filament\Support\AnalyticsFilterFields;
use App\Filament\Support\ExportName;
use App\Filament\Widgets;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Risk\RiskEvaluationService;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Maatwebsite\Excel\Facades\Excel;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Tableau de bord';

    protected static ?string $navigationGroup = 'Pilotage';

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?int $navigationSort = 1;

    public function getSubheading(): string
    {
        return AnalyticsFilterFields::periodLabel($this->filters);
    }

    public function filtersForm(Form $form): Form
    {
        return $form->schema([
            Section::make()->schema(AnalyticsFilterFields::all())->columns(['sm' => 2, 'lg' => 5]),
        ])->columns(1);
    }

    public function getColumns(): array
    {
        return ['default' => 1, 'lg' => 2, 'xl' => 3];
    }

    /** Les indicateurs clés passent au-dessus des filtres, mais les suivent comme les autres blocs. */
    protected function getHeaderWidgets(): array
    {
        return [Widgets\KpiOverview::class];
    }

    public function getWidgetData(): array
    {
        return ['filters' => $this->filters];
    }

    public function getWidgets(): array
    {
        return [
            Widgets\AverageEvolutionChart::class,
            Widgets\RiskDistributionChart::class,
            Widgets\RiskByClassChart::class,
            Widgets\TopFactorsChart::class,
            Widgets\PerformanceMapChart::class,
            Widgets\AttendanceEvolutionChart::class,
            Widgets\EngagementChart::class,
            Widgets\RiskHistoryChart::class,
            Widgets\PriorityStudentsTable::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reset')
                ->label('Réinitialiser les filtres')
                ->color('gray')
                ->icon('heroicon-m-x-mark')
                ->visible(fn () => array_filter($this->filters ?? []) !== [])
                ->action(function () {
                    $this->getFiltersForm()->fill();
                    $this->updatedFilters();
                }),
            Action::make('report')
                ->label('Exporter le rapport')
                ->color('gray')
                ->icon('heroicon-m-arrow-down-tray')
                ->action(fn () => Excel::download(
                    new FullReportExport(auth()->user(), AnalyticsFilters::fromArray($this->filters)),
                    ExportName::make('rapport-risque', 'xlsx'),
                )),
            Action::make('evaluate')
                ->label('Évaluer le risque')
                ->icon('heroicon-m-arrow-path')
                ->visible(fn () => auth()->user()->isResponsable())
                ->modalDescription("Enregistre l'évaluation de tous les étudiants à la date choisie et met à jour les alertes.")
                ->modalSubmitActionLabel("Lancer l'évaluation")
                ->form([
                    DatePicker::make('date')->label("Date d'évaluation")->default(today())->maxDate(today())->required(),
                ])
                ->action(function (array $data, RiskEvaluationService $service) {
                    abort_unless(auth()->user()->isResponsable(), 403);
                    $summary = $service->evaluate(CarbonImmutable::parse($data['date']));

                    Notification::make()->success()->title('Évaluation terminée')
                        ->body("{$summary['students']} étudiants évalués, {$summary['alerts']} nouvelles alertes.")->send();
                }),
        ];
    }
}
