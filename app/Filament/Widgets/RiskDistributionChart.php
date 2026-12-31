<?php

namespace App\Filament\Widgets;

use App\Enums\RiskLevel;
use Filament\Support\RawJs;

class RiskDistributionChart extends AnalyticsChart
{
    protected static ?string $heading = 'Répartition du risque';

    protected static ?string $subheading = 'Tous les étudiants correspondant aux filtres';

    protected function chart(): array
    {
        $counts = $this->analyses()->countBy(fn ($a) => $a->risk->level?->value ?? 'non_evalue');
        $levels = [RiskLevel::High, RiskLevel::Medium, RiskLevel::Low];
        $series = array_map(fn (RiskLevel $l) => $counts->get($l->value, 0), $levels);
        $labels = array_map(fn (RiskLevel $l) => $l->getLabel(), $levels);
        $colors = array_map(fn (RiskLevel $l) => $l->hex(), $levels);

        if ($counts->has('non_evalue')) {
            $series[] = $counts['non_evalue'];
            $labels[] = 'Non évalué';
            $colors[] = '#a1a1aa';
        }

        return [
            'chart' => ['type' => 'donut', 'height' => 285],
            'series' => array_sum($series) > 0 ? $series : [],
            'labels' => $labels,
            'colors' => $colors,
            'stroke' => ['width' => 2, 'colors' => ['transparent']],
            'legend' => ['position' => 'bottom', 'horizontalAlign' => 'center'],
            'plotOptions' => ['pie' => ['donut' => ['size' => '68%', 'labels' => [
                'show' => true, 'total' => ['show' => true, 'label' => 'Étudiants'],
            ]]]],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        { legend: { formatter: (name, o) => name + ' : ' + o.w.globals.series[o.seriesIndex] } }
        JS);
    }
}
