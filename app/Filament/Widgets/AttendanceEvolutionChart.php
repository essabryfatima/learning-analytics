<?php

namespace App\Filament\Widgets;

use App\Enums\RiskFactor;

class AttendanceEvolutionChart extends AnalyticsChart
{
    protected static ?string $heading = "Évolution de l'assiduité";

    protected static ?string $subheading = 'Taux hebdomadaire, en %';

    protected function chart(): array
    {
        $students = $this->analyses()->pluck('student');
        $weeks = $this->trends()->weeks($students, $this->context());
        $config = $this->analytics()->config();
        $data = $this->trends()->attendance($students, $weeks, $config);
        $rule = collect($config->rules)->firstWhere('factor', RiskFactor::Attendance);
        $lowest = collect($data)->push($rule?->start)->filter(fn ($v) => $v !== null)->min() ?? 0;

        return [
            'chart' => ['type' => 'area', 'height' => 285],
            'series' => $this->seriesOrEmpty([['name' => 'Assiduité', 'data' => $data]]),
            'xaxis' => ['categories' => $this->trends()->labels($weeks), 'tickAmount' => 6],
            'yaxis' => ['min' => max(0, floor(($lowest - 5) / 10) * 10), 'max' => 100, 'tickAmount' => 4, 'decimalsInFloat' => 0],
            'colors' => [self::SERIES[1]],
            'stroke' => ['width' => 3, 'curve' => 'monotoneCubic'],
            'fill' => $this->gradient(self::SERIES[1], endOpacity: 0.03),
            'annotations' => ['yaxis' => $rule ? [$this->threshold($rule->start, 'Seuil de début', '#8b96cf')] : []],
        ];
    }
}
