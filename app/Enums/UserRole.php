<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    case Responsable = 'responsable';
    case Teacher = 'enseignant';

    public function getLabel(): string
    {
        return match ($this) {
            self::Responsable => 'Responsable pédagogique',
            self::Teacher => 'Enseignant',
        };
    }

    public function getColor(): string
    {
        return $this === self::Responsable ? 'primary' : 'gray';
    }
}
