<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum AlertType: string implements HasColor, HasIcon, HasLabel
{
    case LevelUp = 'aggravation';
    case ScoreJump = 'hausse_rapide';
    case LevelDown = 'amelioration';

    public function getLabel(): string
    {
        return match ($this) {
            self::LevelUp => 'Aggravation',
            self::ScoreJump => 'Hausse rapide',
            self::LevelDown => 'Amélioration',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::LevelUp => 'danger',
            self::ScoreJump => 'warning',
            self::LevelDown => 'success',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::LevelUp => 'heroicon-m-arrow-trending-up',
            self::ScoreJump => 'heroicon-m-bolt',
            self::LevelDown => 'heroicon-m-arrow-trending-down',
        };
    }
}
