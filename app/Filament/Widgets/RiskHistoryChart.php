<?php

namespace App\Filament\Widgets;

use App\Enums\RiskLevel;
use App\Models\RiskAssessment;

class RiskHistoryChart extends AnalyticsChart
{
    protected static ?string $heading = 'Historique du risque';

    protected static ?string $subheading = 'Étudiants à risque à chaque évaluation enregistrée, tous modules';

    protected function chart(): array
    {
        $context = $this->context();
        $rows = RiskAssessment::query()
            ->selectRaw('assessed_on, level, COUNT(*) as total')
            ->whereIn('student_id', $this->analyses()->keys())
            ->whereBetween('assessed_on', [$context->from->toDateString(), $context->to->toDateString()])
            ->groupBy('assessed_on', 'level')->orderBy('assessed_on')
            ->toBase()->get();

        $dates = $rows->pluck('assessed_on')->unique()->values();
        $levels = [RiskLevel::High, RiskLevel::Medium];

        return [
            'chart' => ['type' => 'bar', 'stacked' => true, 'height' => 285],
            'series' => $dates->isEmpty() ? [] : array_map(fn (RiskLevel $level) => [
                'name' => $level->getLabel(),
                'data' => $dates->map(fn ($d) => (int) ($rows->first(fn ($r) => $r->assessed_on === $d && $r->level === $level->value)->total ?? 0))->all(),
            ], $levels),
            'colors' => array_map(fn (RiskLevel $l) => $l->hex(), $levels),
            'xaxis' => ['categories' => $dates->map(fn ($d) => now()->parse($d)->translatedFormat('j M'))->all(), 'tickAmount' => 6],
            'yaxis' => ['min' => 0, 'forceNiceScale' => true, 'decimalsInFloat' => 0],
            'stroke' => ['width' => 1, 'colors' => ['transparent']],
            'plotOptions' => ['bar' => ['columnWidth' => '50%', 'borderRadius' => 5, 'borderRadiusApplication' => 'around', 'borderRadiusWhenStacked' => 'all']],
        ];
    }
}
