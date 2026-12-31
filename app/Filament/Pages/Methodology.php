<?php

namespace App\Filament\Pages;

use App\Services\Analytics\AnalyticsService;
use Filament\Pages\Page;

/** Documente le calcul avec les paramètres en vigueur : la page suit les règles enregistrées. */
class Methodology extends Page
{
    protected static ?string $title = 'Méthodologie';

    protected static ?string $slug = 'methodologie';

    protected static ?string $navigationGroup = 'Pilotage';

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.methodology';

    protected function getViewData(): array
    {
        return ['config' => app(AnalyticsService::class)->config()];
    }
}
