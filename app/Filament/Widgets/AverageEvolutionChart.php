<?php

namespace App\Filament\Widgets;

class AverageEvolutionChart extends AnalyticsChart
{
    protected static ?string $heading = 'Évolution des notes par classe';

    protected static ?string $subheading = 'Moyenne des évaluations de chaque semaine, sur 20';

    protected int|string|array $columnSpan = ['xl' => 2];

    protected function chart(): array
    {
        $students = $this->analyses()->pluck('student');
        $weeks = $this->trends()->weeks($students, $this->context());
        // Au-delà de huit classes, une moyenne unique reste lisible.
        $groups = $students->groupBy(fn ($s) => $s->schoolClass->code)->sortKeys();
        $groups = $groups->count() > 8 ? collect(['Toutes les classes' => $students]) : $groups;

        $series = $groups->map(fn ($group, $code) => [
            'name' => (string) $code,
            'data' => $this->trends()->averages($group->pluck('id')->all(), $weeks),
        ])->values()->all();

        // On ne garde que les semaines où une évaluation a eu lieu.
        $labels = $this->trends()->labels($weeks);
        $kept = array_values(array_filter(array_keys($labels), fn (int $i) => collect($series)->contains(fn ($s) => $s['data'][$i] !== null)));

        return [
            'chart' => ['type' => 'line', 'height' => 330, 'dropShadow' => ['enabled' => true, 'top' => 6, 'blur' => 6, 'opacity' => 0.35]],
            'series' => $kept === [] ? [] : array_map(fn ($s) => [
                'name' => $s['name'], 'data' => array_map(fn (int $i) => $s['data'][$i], $kept),
            ], $series),
            'xaxis' => ['categories' => array_map(fn (int $i) => $labels[$i], $kept)],
            'yaxis' => ['min' => 0, 'max' => 20, 'tickAmount' => 4, 'decimalsInFloat' => 0],
            'stroke' => ['width' => 3, 'curve' => 'monotoneCubic'],
            'markers' => ['size' => 4, 'strokeWidth' => 0, 'hover' => ['size' => 7]],
        ];
    }
}
