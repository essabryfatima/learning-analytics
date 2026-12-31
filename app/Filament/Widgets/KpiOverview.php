<?php

namespace App\Filament\Widgets;

use App\Enums\RiskFactor;
use App\Enums\RiskLevel;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\Statistics;
use App\Services\Analytics\StudentAnalysis;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/** Bandeau des indicateurs clés, en tête du tableau de bord. */
class KpiOverview extends Widget
{
    use InteractsWithPageFilters;

    protected static string $view = 'filament.widgets.kpi-overview';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $analyses = app(AnalyticsService::class)->analyse(auth()->user(), AnalyticsFilters::fromArray($this->filters));
        $total = $analyses->count();
        $count = fn (RiskLevel $level) => $analyses->filter(fn (StudentAnalysis $a) => $a->risk->level === $level)->count();
        $mean = fn (RiskFactor $factor) => Statistics::mean(
            $analyses->map(fn (StudentAnalysis $a) => $a->indicators->value($factor)),
        );
        $share = fn (int $n) => $total > 0 ? number_format(100 * $n / $total, 1, ',', ' ').' % des étudiants' : 'Aucun étudiant';
        $high = $count(RiskLevel::High);
        $medium = $count(RiskLevel::Medium);
        $unrated = $analyses->filter(fn (StudentAnalysis $a) => $a->risk->level === null)->count();
        $negative = $analyses->filter(fn (StudentAnalysis $a) => $a->hasNegativeTrend())->count();

        // « part » : la valeur affichée ramenée sur 100, pour remplir l'anneau.
        $ring = fn (string $label, RiskFactor $factor, string $detail, int $scale, string $color) => [
            'label' => $label, 'value' => $factor->format($mean($factor)), 'detail' => $detail, 'color' => $color,
            'part' => round(100 * ($mean($factor) ?? 0) / $scale, 1),
        ];

        return [
            'high' => ['value' => $high, 'detail' => $share($high)],
            'others' => [
                ['label' => 'Risque moyen', 'value' => $medium, 'detail' => $share($medium), 'icon' => RiskLevel::Medium->getIcon(), 'color' => 'moyen'],
                ['label' => 'Tendance négative', 'value' => $negative, 'detail' => 'Notes ou connexions en baisse', 'icon' => 'heroicon-m-arrow-trending-down', 'color' => 'baisse'],
            ],
            'rings' => [
                $ring('Moyenne générale', RiskFactor::Average, $total.' étudiants suivis'.($unrated ? ", dont {$unrated} non évalués" : ''), 20, 'magenta'),
                $ring("Taux d'assiduité", RiskFactor::Attendance, 'Heures suivies sur heures prévues', 100, 'turquoise'),
                $ring('Régularité des connexions', RiskFactor::LoginRegularity, 'Semaines actives sur la plateforme', 100, 'violet'),
            ],
        ];
    }
}
