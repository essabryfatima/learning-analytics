<?php

namespace App\Filament\Widgets;

use App\Enums\RiskFactor;

class TopFactorsChart extends AnalyticsChart
{
    protected static ?string $heading = 'Facteurs déclenchés';

    protected static ?string $subheading = 'Étudiants ayant franchi le seuil de début de chaque règle';

    protected function chart(): array
    {
        $counts = [];

        foreach ($this->analytics()->config()->rules as $rule) {
            $counts[$rule->factor->value] = 0;
        }

        foreach ($this->analyses() as $analysis) {
            foreach ($analysis->risk->triggeredFactors() as $factor) {
                $counts[$factor->factor->value]++;
            }
        }

        arsort($counts);

        return [
            'chart' => ['type' => 'bar', 'height' => 285],
            'series' => $this->analyses()->isEmpty() ? [] : [['name' => 'Étudiants', 'data' => array_values($counts)]],
            'xaxis' => [
                'categories' => array_map(fn (string $f) => RiskFactor::from($f)->getLabel(), array_keys($counts)),
                'max' => (int) ceil(max([1, ...array_values($counts)]) * 1.2), // place pour les étiquettes
                'labels' => ['show' => false],
            ],
            'yaxis' => ['labels' => ['maxWidth' => 190]],
            'colors' => [self::SERIES[2]],
            'fill' => $this->gradient('#8b5cf6', 'horizontal'),
            'plotOptions' => ['bar' => ['horizontal' => true, 'barHeight' => '26%', 'borderRadius' => 5, 'dataLabels' => ['position' => 'top']]],
            'dataLabels' => ['enabled' => true, 'textAnchor' => 'start', 'offsetX' => 18, 'style' => ['fontSize' => '12px', 'colors' => ['#71717a']]],
        ];
    }
}
