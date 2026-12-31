<?php

namespace App\Filament\Widgets;

use App\Services\Analytics\AnalysisContext;
use App\Services\Analytics\AnalyticsFilters;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\StudentAnalysis;
use App\Services\Analytics\TrendSeriesService;
use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

/**
 * Base des graphiques : style commun et réaction aux filtres de la page.
 * Le plugin n'écoute pas ces filtres ; on lui envoie donc les nouvelles options
 * dès que les données calculées changent.
 */
abstract class AnalyticsChart extends ApexChartWidget
{
    use InteractsWithPageFilters;

    /** Ordre fixe des séries, contrôlé pour la distinction daltonienne. */
    protected const SERIES = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647'];

    public ?string $renderedHash = null;

    private ?array $chartMemo = null;

    /** Options ApexCharts propres au graphique ; « series » est obligatoire. */
    abstract protected function chart(): array;

    protected function getChartId(): ?string
    {
        return Str::kebab(class_basename(static::class));
    }

    protected function getOptions(): array
    {
        return $this->chartMemo ??= array_replace_recursive([
            'chart' => [
                'height' => 300,
                'fontFamily' => 'inherit',
                'toolbar' => ['show' => false],
                'zoom' => ['enabled' => false],
                'animations' => ['enabled' => false],
            ],
            'colors' => self::SERIES,
            'dataLabels' => ['enabled' => false],
            'grid' => ['borderColor' => 'rgba(128,128,128,0.18)', 'strokeDashArray' => 0],
            'legend' => ['position' => 'top', 'horizontalAlign' => 'left', 'fontSize' => '13px'],
            'noData' => ['text' => 'Aucune donnée pour ces filtres', 'style' => ['fontSize' => '14px']],
        ], $this->chart());
    }

    /** Nombres au format français : axes lisibles, infobulles avec leurs décimales. */
    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
        {
            yaxis: { labels: { formatter: (v) => typeof v === 'number' ? v.toLocaleString('fr-FR', { maximumFractionDigits: 1 }) : v } },
            tooltip: { y: { formatter: (v) => typeof v === 'number' ? v.toLocaleString('fr-FR', { maximumFractionDigits: 2 }) : 'Non mesuré' } },
        }
        JS);
    }

    public function render(): View
    {
        $options = $this->getOptions();
        $hash = md5(json_encode($options));

        if ($this->renderedHash !== null && $this->renderedHash !== $hash) {
            $this->dispatch('updateOptions', options: $options)->self();
        }

        $this->renderedHash = $hash;
        $this->options = null; // déjà transmis au navigateur par la vue

        return parent::render();
    }

    protected function appliedFilters(): AnalyticsFilters
    {
        return AnalyticsFilters::fromArray($this->filters);
    }

    protected function analytics(): AnalyticsService
    {
        return app(AnalyticsService::class);
    }

    protected function trends(): TrendSeriesService
    {
        return app(TrendSeriesService::class);
    }

    protected function context(): AnalysisContext
    {
        return $this->appliedFilters()->context($this->analytics()->config()->windowDays);
    }

    /** @return Collection<int, StudentAnalysis> */
    protected function analyses(): Collection
    {
        return $this->analytics()->analyse(auth()->user(), $this->appliedFilters());
    }

    /** Remplace une série entièrement vide pour laisser place au message « Aucune donnée ». */
    protected function seriesOrEmpty(array $series): array
    {
        foreach ($series as $serie) {
            foreach ($serie['data'] as $value) {
                if ($value !== null) {
                    return $series;
                }
            }
        }

        return [];
    }

    /** Ligne de seuil horizontale avec son libellé. */
    protected function threshold(float $value, string $label, string $color): array
    {
        return [
            'y' => $value,
            'borderColor' => $color,
            'strokeDashArray' => 4,
            'label' => [
                'text' => $label, 'position' => 'left', 'textAnchor' => 'start', 'borderWidth' => 0, 'offsetY' => 15,
                'style' => ['background' => 'transparent', 'color' => '#71717a', 'fontSize' => '11px'],
            ],
        ];
    }
}
