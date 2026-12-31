<?php

namespace App\Filament\Widgets\Student;

class StudentAbsencesChart extends StudentChart
{
    protected static ?string $heading = "Heures d'absence par semaine";

    protected static ?string $subheading = 'Justifiées ou non';

    protected int|string|array $columnSpan = 'full';

    protected function chart(): array
    {
        $weeks = $this->trends()->weeks(collect([$this->record]), $this->context());

        return [
            'chart' => ['type' => 'bar', 'stacked' => true, 'height' => 240],
            'series' => $weeks === [] ? [] : [
                ['name' => 'Non justifiées', 'data' => $this->trends()->absentHours($this->record->id, $weeks, false)],
                ['name' => 'Justifiées', 'data' => $this->trends()->absentHours($this->record->id, $weeks, true)],
            ],
            'colors' => [self::SERIES[1], '#a1a1aa'],
            'xaxis' => ['categories' => $this->trends()->labels($weeks), 'tickAmount' => 6],
            'yaxis' => ['min' => 0, 'forceNiceScale' => true, 'decimalsInFloat' => 0],
            'stroke' => ['width' => 1, 'colors' => ['transparent']],
            'plotOptions' => ['bar' => ['columnWidth' => '45%', 'borderRadius' => 3]],
        ];
    }
}
