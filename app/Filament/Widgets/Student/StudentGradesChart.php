<?php

namespace App\Filament\Widgets\Student;

class StudentGradesChart extends StudentChart
{
    protected static ?string $heading = 'Évolution des notes';

    protected static ?string $subheading = 'Moyenne des évaluations de chaque semaine, sur 20';

    protected function chart(): array
    {
        $weeks = $this->trends()->weeks(collect([$this->record]), $this->context());
        $student = $this->trends()->averages([$this->record->id], $weeks);
        $class = $this->trends()->averages($this->classAnalyses()->keys()->all(), $weeks);
        $labels = $this->trends()->labels($weeks);
        $kept = array_keys(array_filter($student, fn ($v) => $v !== null));

        return [
            'chart' => ['type' => 'line', 'height' => 280],
            'series' => $kept === [] ? [] : [
                ['name' => 'Étudiant', 'data' => array_map(fn ($i) => $student[$i], $kept)],
                ['name' => 'Classe', 'data' => array_map(fn ($i) => $class[$i], $kept)],
            ],
            'colors' => $this->studentAndClassColors(),
            'xaxis' => ['categories' => array_map(fn ($i) => $labels[$i], $kept)],
            'yaxis' => ['min' => 0, 'max' => 20, 'tickAmount' => 4, 'decimalsInFloat' => 0],
            'stroke' => ['width' => 3, 'curve' => 'monotoneCubic'],
            'markers' => ['size' => 4, 'strokeWidth' => 0, 'hover' => ['size' => 7]],
        ];
    }
}
