<?php

namespace App\Filament\Widgets;

class EngagementChart extends AnalyticsChart
{
    protected static ?string $heading = 'Connexions à la plateforme';

    protected function getSubheading(): string
    {
        return 'Connexions moyennes par étudiant et par semaine'
            .($this->appliedFilters()->moduleId ? ' (tous modules : les connexions ne sont pas liées à un module)' : '');
    }

    protected function chart(): array
    {
        $students = $this->analyses()->pluck('student');
        $weeks = $this->trends()->weeks($students, $this->context());
        $data = $this->trends()->logins($students->pluck('id')->all(), $weeks);

        return [
            'chart' => ['type' => 'bar', 'height' => 285],
            'series' => array_sum($data) > 0 ? [['name' => 'Connexions par étudiant', 'data' => $data]] : [],
            'xaxis' => ['categories' => $this->trends()->labels($weeks), 'tickAmount' => 6],
            'yaxis' => ['min' => 0, 'decimalsInFloat' => 1],
            'fill' => $this->gradient('#0b6f78'),
            'plotOptions' => ['bar' => ['columnWidth' => '60%', 'borderRadius' => 5, 'borderRadiusApplication' => 'end']],
        ];
    }
}
