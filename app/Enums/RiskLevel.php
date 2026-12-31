<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum RiskLevel: string implements HasColor, HasIcon, HasLabel
{
    case Low = 'faible';
    case Medium = 'moyen';
    case High = 'eleve';

    public function getLabel(): string
    {
        return match ($this) {
            self::Low => 'Risque faible',
            self::Medium => 'Risque moyen',
            self::High => 'Risque élevé',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Low => 'success',
            self::Medium => 'warning',
            self::High => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Low => 'heroicon-m-check-circle',
            self::Medium => 'heroicon-m-exclamation-circle',
            self::High => 'heroicon-m-exclamation-triangle',
        };
    }

    /** Couleur utilisée dans les graphiques. */
    public function hex(): string
    {
        return match ($this) {
            self::Low => '#1fb583',
            self::Medium => '#f39a2b',
            self::High => '#f4556a',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Low => 0,
            self::Medium => 1,
            self::High => 2,
        };
    }

    public function isAtRisk(): bool
    {
        return $this !== self::Low;
    }
}
