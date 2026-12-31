<?php

namespace App\Filament\Widgets;

use App\Enums\RiskLevel;

class RiskByClassChart extends AnalyticsChart
{
    protected static ?string $heading = 'Risque par classe';

    protected static ?string $subheading = "Nombre d'étudiants par niveau";

    protected function chart(): array
    {
        $classes = $this->analyses()->groupBy(fn ($a) => $a->student->schoolClass->code)->sortKeys();
        $levels = [RiskLevel::High, RiskLevel::Medium, RiskLevel::Low];

        return [
            'chart' => ['type' => 'bar', 'stacked' => true, 'height' => 285],
            'series' => $classes->isEmpty() ? [] : array_map(fn (RiskLevel $level) => [
                'name' => $level->getLabel(),
                'data' => $classes->map(fn ($g) => $g->filter(fn ($a) => $a->risk->level === $level)->count())->values()->all(),
            ], $levels),
            'colors' => array_map(fn (RiskLevel $l) => $l->hex(), $levels),
            'xaxis' => ['categories' => $classes->keys()->all()],
            'stroke' => ['show' => false],
            'plotOptions' => ['bar' => ['horizontal' => true, 'barHeight' => '34%', 'borderRadius' => 5, 'borderRadiusApplication' => 'around', 'borderRadiusWhenStacked' => 'all']],
        ];
    }
}
