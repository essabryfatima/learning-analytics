<?php

namespace App\Filament\Widgets\Student;

class StudentLoginsChart extends StudentChart
{
    protected static ?string $heading = 'Connexions par semaine';

    protected static ?string $subheading = 'Comparées à la moyenne de la classe, tous modules';

    protected function chart(): array
    {
        $weeks = $this->trends()->weeks(collect([$this->record]), $this->context());
        $student = $this->trends()->logins([$this->record->id], $weeks);
        $class = $this->trends()->logins($this->classAnalyses()->keys()->all(), $weeks);

        return [
            'chart' => ['type' => 'bar', 'height' => 280],
            'series' => array_sum($class) > 0 ? [
                ['name' => 'Étudiant', 'data' => $student], ['name' => 'Classe', 'data' => $class],
            ] : [],
            'colors' => $this->studentAndClassColors(),
            'xaxis' => ['categories' => $this->trends()->labels($weeks), 'tickAmount' => 6],
            'yaxis' => ['min' => 0, 'decimalsInFloat' => 0],
            'stroke' => ['show' => true, 'width' => 1, 'colors' => ['transparent']],
            'plotOptions' => ['bar' => ['columnWidth' => '70%', 'borderRadius' => 2, 'borderRadiusApplication' => 'end']],
        ];
    }
}
