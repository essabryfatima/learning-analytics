<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AlertStatus: string implements HasColor, HasLabel
{
    case New = 'nouvelle';
    case InProgress = 'en_cours';
    case Closed = 'cloturee';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nouvelle',
            self::InProgress => 'En cours de suivi',
            self::Closed => 'Clôturée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'danger',
            self::InProgress => 'warning',
            self::Closed => 'gray',
        };
    }
}
