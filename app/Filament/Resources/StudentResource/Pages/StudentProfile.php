<?php

namespace App\Filament\Resources\StudentResource\Pages;

use App\Exports\StudentReportExport;
use App\Filament\Resources\StudentResource;
use App\Filament\Support\AnalyticsFilterFields;
use App\Filament\Support\ExportName;
use App\Filament\Widgets\Student as Widgets;
use App\Models\Module;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Maatwebsite\Excel\Facades\Excel;

/** Fiche d'un étudiant : pourquoi il est classé ainsi, comment il évolue, que faire. */
class StudentProfile extends Page
{
    use HasFiltersForm;
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected static string $view = 'filament.pages.student-profile';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->record->loadMissing('schoolClass');
    }

    /** Les filtres d'une fiche ne doivent pas suivre l'utilisateur sur la suivante. */
    public function persistsFiltersInSession(): bool
    {
        return false;
    }

    public static function canAccess(array $parameters = []): bool
    {
        return isset($parameters['record']) && StudentResource::canView($parameters['record']);
    }

    public function getTitle(): string
    {
        return $this->getRecord()->full_name;
    }

    public function getBreadcrumbs(): array
    {
        return [StudentResource::getUrl() => 'Étudiants', $this->getTitle()];
    }

    public function getSubheading(): string
    {
        return AnalyticsFilterFields::periodLabel($this->filters);
    }

    public function filtersForm(Form $form): Form
    {
        return $form->schema([
            Section::make()->schema([
                Select::make('module_id')->label('Module')->placeholder('Tous les modules')->live()
                    ->options(fn () => Module::query()
                        ->whereHas('teachings', fn ($q) => $q->where('school_class_id', $this->getRecord()->school_class_id))
                        ->orderBy('name')->pluck('name', 'id')),
                ...AnalyticsFilterFields::period(),
            ])->columns(['sm' => 3]),
        ])->columns(1);
    }

    public function getWidgets(): array
    {
        return [
            Widgets\RiskExplanation::class,
            Widgets\StudentRiskHistoryChart::class,
            Widgets\StudentGradesChart::class,
            Widgets\StudentModulesChart::class,
            Widgets\StudentLoginsChart::class,
            Widgets\StudentAbsencesChart::class,
            Widgets\StudentGradesTable::class,
            Widgets\StudentAlertsTable::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Exporter le dossier')
                ->color('gray')
                ->icon('heroicon-m-arrow-down-tray')
                ->action(function (AnalyticsService $service) {
                    $student = $this->getRecord();
                    $filters = AnalyticsFilters::fromArray(['student_id' => $student->id] + ($this->filters ?? []));
                    $analysis = $service->analyse(auth()->user(), $filters)->get($student->id);
                    abort_if($analysis === null, 404);

                    return Excel::download(
                        new StudentReportExport($analysis, $filters->context($service->config()->windowDays)),
                        ExportName::make('dossier-'.preg_replace('/[^A-Za-z0-9_-]/', '_', $student->student_number), 'xlsx'),
                    );
                }),
            EditAction::make()->record($this->getRecord())->url(StudentResource::getUrl('edit', ['record' => $this->getRecord()])),
        ];
    }
}
