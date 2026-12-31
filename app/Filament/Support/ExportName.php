<?php

namespace App\Filament\Support;

use App\Models\SchoolClass;

class ExportName
{
    /** Le nom du fichier signale les données de démonstration, même hors de l'application. */
    public static function make(string $name, string $extension): string
    {
        return $name.(self::isDemo() ? '-DEMO' : '').'-'.today()->format('Y-m-d').'.'.$extension;
    }

    public static function isDemo(): bool
    {
        return SchoolClass::query()->visibleTo(auth()->user())->where('is_demo', true)->exists();
    }
}
