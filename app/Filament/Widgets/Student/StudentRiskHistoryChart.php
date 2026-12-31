<?php

namespace App\Filament\Widgets\Student;

use App\Models\RiskAssessment;

class StudentRiskHistoryChart extends StudentChart
{
    protected static ?string $heading = 'Évolution du risque';

    protected static ?string $subheading = 'Score enregistré à chaque évaluation, tous modules';

    protected function chart(): array
    {
        $context = $this->context();
        $config = $this->analytics()->config();
        $assessments = RiskAssessment::query()
            ->where('student_id', $this->record->id)
            ->whereBetween('assessed_on', [$context->from->toDateString(), $context->to->toDateString()])
            ->orderBy('assessed_on')->get();

        return [
            'chart' => ['type' => 'line', 'height' => 280],
            'series' => $this->seriesOrEmpty([['name' => 'Score de risque', 'data' => $assessments->pluck('score')->all()]]),
            'xaxis' => ['categories' => $assessments->map(fn ($a) => $a->assessed_on->translatedFormat('j M'))->all(), 'tickAmount' => 6],
            'yaxis' => ['min' => 0, 'max' => 100, 'tickAmount' => 4, 'decimalsInFloat' => 0],
            'stroke' => ['width' => 2, 'curve' => 'straight'],
            'markers' => ['size' => 4],
            'annotations' => ['yaxis' => [
                $this->threshold($config->mediumThreshold, 'Moyen', '#fbb315'),
                $this->threshold($config->highThreshold, 'Élevé', '#dc3c3d'),
            ]],
        ];
    }
}
