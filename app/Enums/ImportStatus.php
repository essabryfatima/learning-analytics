<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ImportStatus: string implements HasColor, HasLabel
{
    case Completed = 'termine';
    case Partial = 'partiel';
    case Failed = 'echec';
    case Simulated = 'simulation';

    public function getLabel(): string
    {
        return match ($this) {
            self::Completed => 'Terminé',
            self::Partial => 'Terminé avec rejets',
            self::Failed => 'Échec',
            self::Simulated => 'Simulation',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Completed => 'success',
            self::Partial => 'warning',
            self::Failed => 'danger',
            self::Simulated => 'info',
        };
    }
}
