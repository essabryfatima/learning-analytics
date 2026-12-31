<?php

namespace App\Filament\Widgets;

use App\Enums\RiskFactor;
use App\Enums\RiskLevel;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\Statistics;
use App\Services\Analytics\StudentAnalysis;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KpiOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?string $pollingInterval = null;

    protected static bool $isLazy = false;

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $analyses = app(AnalyticsService::class)->analyse(auth()->user(), AnalyticsFilters::fromArray($this->filters));
        $total = $analyses->count();
        $count = fn (RiskLevel $level) => $analyses->filter(fn (StudentAnalysis $a) => $a->risk->level === $level)->count();
        $mean = fn (RiskFactor $factor) => $factor->format(Statistics::mean(
            $analyses->map(fn (StudentAnalysis $a) => $a->indicators->value($factor)),
        ));
        $share = fn (int $n) => $total > 0 ? number_format(100 * $n / $total, 1, ',', ' ').' % des étudiants' : 'Aucun étudiant';
        $high = $count(RiskLevel::High);
        $medium = $count(RiskLevel::Medium);
        $unrated = $analyses->filter(fn (StudentAnalysis $a) => $a->risk->level === null)->count();
        $negative = $analyses->filter(fn (StudentAnalysis $a) => $a->hasNegativeTrend())->count();

        return [
            Stat::make('Risque élevé', $high)
                ->description($share($high))->descriptionIcon(RiskLevel::High->getIcon())->color('danger'),
            Stat::make('Risque moyen', $medium)
                ->description($share($medium))->descriptionIcon(RiskLevel::Medium->getIcon())->color('warning'),
            Stat::make('Tendance négative', $negative)
                ->description('Notes ou connexions en baisse')->descriptionIcon('heroicon-m-arrow-trending-down')->color('gray'),
            Stat::make('Moyenne générale', $mean(RiskFactor::Average))
                ->description($total.' étudiants suivis'.($unrated ? ", dont {$unrated} non évalués" : ''))->color('gray'),
            Stat::make("Taux d'assiduité", $mean(RiskFactor::Attendance))
                ->description('Heures suivies sur heures prévues')->color('gray'),
            Stat::make('Régularité des connexions', $mean(RiskFactor::LoginRegularity))
                ->description('Semaines actives sur la plateforme')->color('gray'),
        ];
    }
}
