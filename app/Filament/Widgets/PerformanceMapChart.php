<?php

namespace App\Filament\Widgets;

use App\Enums\RiskLevel;
use App\Filament\Resources\StudentResource;
use Filament\Support\RawJs;

class PerformanceMapChart extends AnalyticsChart
{
    protected static ?string $heading = 'Moyenne et assiduité';

    protected static ?string $subheading = 'Un point par étudiant ; cliquer pour ouvrir sa fiche';

    protected function chart(): array
    {
        $measured = $this->analyses()->filter(
            fn ($a) => $a->risk->level && $a->indicators->average !== null && $a->indicators->attendance !== null,
        );
        $levels = [RiskLevel::High, RiskLevel::Medium, RiskLevel::Low];
        $min = min(90, floor(($measured->min(fn ($a) => $a->indicators->attendance) ?? 0) / 10) * 10);

        return [
            'chart' => ['type' => 'scatter', 'height' => 285],
            'series' => $measured->isEmpty() ? [] : array_map(fn (RiskLevel $level) => [
                'name' => $level->getLabel(),
                'data' => $measured->filter(fn ($a) => $a->risk->level === $level)->map(fn ($a) => [
                    'x' => $a->indicators->attendance,
                    'y' => $a->indicators->average,
                    'student' => $a->student->full_name.' ('.$a->student->schoolClass->code.')',
                    'score' => $a->risk->score,
                    'url' => StudentResource::getUrl('view', ['record' => $a->student]),
                ])->values()->all(),
            ], $levels),
            'colors' => array_map(fn (RiskLevel $l) => $l->hex(), $levels),
            'xaxis' => ['type' => 'numeric', 'min' => $min, 'max' => 100, 'tickAmount' => (100 - $min) / 10, 'title' => ['text' => 'Assiduité (%)']],
            'yaxis' => ['min' => 0, 'max' => 20, 'tickAmount' => 4, 'decimalsInFloat' => 0, 'title' => ['text' => 'Moyenne /20']],
            'markers' => ['size' => 6, 'strokeWidth' => 0, 'hover' => ['size' => 9], 'shape' => ['triangle', 'square', 'circle']],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        {
            chart: { events: { markerClick: (e, c, o) => {
                const p = c.w.config.series[o.seriesIndex]?.data[o.dataPointIndex]
                if (p?.url) window.location.href = p.url
            } } },
            xaxis: { labels: { formatter: (v) => Math.round(v) } },
            tooltip: { custom: ({ seriesIndex, dataPointIndex, w }) => {
                const p = w.config.series[seriesIndex].data[dataPointIndex]
                const box = document.createElement('div')
                box.style.padding = '8px 12px'
                ;[p.student, 'Moyenne : ' + p.y.toLocaleString('fr-FR') + '/20', 'Assiduité : ' + p.x.toLocaleString('fr-FR') + ' %', 'Score de risque : ' + p.score.toLocaleString('fr-FR')].forEach((t, i) => {
                    const line = document.createElement(i ? 'div' : 'strong')
                    line.textContent = t
                    box.appendChild(line)
                })
                return box.outerHTML
            } },
        }
        JS);
    }
}
