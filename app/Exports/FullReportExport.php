<?php

namespace App\Exports;

use App\Enums\RiskFactor;
use App\Enums\RiskLevel;
use App\Filament\Support\ExportName;
use App\Models\Module;
use App\Models\RiskAlert;
use App\Models\User;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\Statistics;
use App\Services\Risk\RiskConfiguration;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Rapport complet : synthèse, classes, étudiants, alertes et règles appliquées. */
class FullReportExport implements WithMultipleSheets
{
    use Exportable;

    public function __construct(private readonly User $user, private readonly AnalyticsFilters $filters) {}

    public function sheets(): array
    {
        $service = app(AnalyticsService::class);
        $analyses = $service->analyse($this->user, $this->filters);
        $config = $service->config();

        return [
            $this->summary($analyses, $config),
            $this->classes($analyses),
            new RiskStudentsExport($analyses),
            $this->alerts($analyses, $config),
            $this->rules($config),
        ];
    }

    private function summary(Collection $analyses, RiskConfiguration $config): SheetFromRows
    {
        $context = $this->filters->context($config->windowDays);
        $count = fn (?RiskLevel $level) => $analyses->filter(fn ($a) => $a->risk->level === $level)->count();

        $rows = [
            ['Établi le', now()->format('d/m/Y H:i')],
            ['Établi par', $this->user->name],
            ['Nature des données', ExportName::isDemo() ? 'DÉMONSTRATION : étudiants et résultats fictifs' : 'Données importées dans l\'application'],
            ['Période', $context->from->format('d/m/Y').' au '.$context->to->format('d/m/Y')],
            ['Module', $context->moduleId ? Module::query()->find($context->moduleId)?->name : 'Tous les modules'],
            ['Étudiants suivis', $analyses->count()],
            ['Risque élevé', $count(RiskLevel::High)],
            ['Risque moyen', $count(RiskLevel::Medium)],
            ['Risque faible', $count(RiskLevel::Low)],
            ['Non évalués', $count(null)],
        ];

        foreach ([RiskFactor::Average, RiskFactor::Attendance, RiskFactor::LoginRegularity] as $factor) {
            $rows[] = [$factor->getLabel(), $factor->format($this->mean($analyses, $factor))];
        }

        return new SheetFromRows('Synthèse', ['Indicateur', 'Valeur'], $rows);
    }

    private function classes(Collection $analyses): SheetFromRows
    {
        return new SheetFromRows('Classes', [
            'Classe', 'Étudiants', 'Risque élevé', 'Risque moyen', 'Moyenne /20', 'Assiduité (%)', 'Régularité connexions (%)',
        ], $analyses->groupBy(fn ($a) => $a->student->schoolClass->code)->sortKeys()->map(fn (Collection $group, $code) => [
            (string) $code, $group->count(),
            $group->filter(fn ($a) => $a->risk->level === RiskLevel::High)->count(),
            $group->filter(fn ($a) => $a->risk->level === RiskLevel::Medium)->count(),
            $this->mean($group, RiskFactor::Average),
            $this->mean($group, RiskFactor::Attendance),
            $this->mean($group, RiskFactor::LoginRegularity),
        ])->values()->all());
    }

    private function alerts(Collection $analyses, RiskConfiguration $config): SheetFromRows
    {
        $context = $this->filters->context($config->windowDays);

        return new SheetFromRows('Alertes', [
            'Date', 'Matricule', 'Étudiant', 'Type', 'Ancien niveau', 'Nouveau niveau', 'Score', 'Motif', 'Statut', 'Suivi par', 'Note de suivi',
        ], RiskAlert::query()->with(['student', 'handler'])
            ->whereIn('student_id', $analyses->keys())
            ->whereBetween('raised_on', [$context->from->toDateString(), $context->to->toDateString()])
            ->orderByDesc('raised_on')->orderByDesc('score')->get()
            ->map(fn (RiskAlert $a) => [
                $a->raised_on->format('d/m/Y'), $a->student->student_number, $a->student->full_name, $a->type->getLabel(),
                $a->previous_level?->getLabel() ?? '', $a->level->getLabel(), $a->score, $a->message,
                $a->status->getLabel(), $a->handler?->name ?? '', $a->follow_up_note ?? '',
            ])->all());
    }

    private function rules(RiskConfiguration $config): SheetFromRows
    {
        $rows = array_map(fn ($rule) => [
            $rule->factor->getLabel(), $rule->weight, $rule->start, $rule->critical, $rule->factor->unit(),
        ], $config->rules);

        $rows[] = ['Seuil du risque moyen', $config->mediumThreshold, null, null, '/100'];
        $rows[] = ['Seuil du risque élevé', $config->highThreshold, null, null, '/100'];

        return new SheetFromRows('Règles appliquées', ['Règle', 'Poids ou seuil', 'Début du risque', 'Seuil critique', 'Unité'], $rows);
    }

    private function mean(Collection $analyses, RiskFactor $factor): ?float
    {
        $mean = Statistics::mean($analyses->map(fn ($a) => $a->indicators->value($factor)));

        return $mean === null ? null : round($mean, 2);
    }
}
