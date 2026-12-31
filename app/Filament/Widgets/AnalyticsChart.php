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

    /** Ordre fixe des séries, contrôlé pour la distinction daltonienne. Rouge, orange et vert restent réservés au risque. */
    protected const SERIES = ['#14a8a6', '#8b5cf6', '#e23cc4', '#4f8df7', '#c026d3', '#0891b2', '#a855f7', '#2dd4bf'];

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
                // Activées ou non par public/js/animations.js, selon les préférences de l'utilisateur.
                'animations' => ['speed' => 1400, 'animateGradually' => ['delay' => 160], 'dynamicAnimation' => ['speed' => 600]],
            ],
            'colors' => self::SERIES,
            'dataLabels' => ['enabled' => false],
            'grid' => ['borderColor' => 'rgba(120,200,205,0.18)', 'strokeDashArray' => 0],
            'legend' => ['position' => 'top', 'horizontalAlign' => 'left', 'fontSize' => '13px', 'markers' => ['size' => 6]],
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

    /** Remplissage en dégradé, de la couleur de la série vers la couleur donnée. */
    protected function gradient(string $to, string $direction = 'vertical', float $endOpacity = 1): array
    {
        return ['type' => 'gradient', 'gradient' => [
            'type' => $direction, 'gradientToColors' => [$to], 'stops' => [0, 100],
            'opacityFrom' => $endOpacity < 1 ? 0.55 : 1, 'opacityTo' => $endOpacity,
        ]];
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
