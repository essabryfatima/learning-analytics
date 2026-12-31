<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ImportType: string implements HasLabel
{
    case Students = 'etudiants';
    case Grades = 'notes';
    case Absences = 'absences';
    case Logins = 'connexions';

    public function getLabel(): string
    {
        return match ($this) {
            self::Students => 'Étudiants',
            self::Grades => 'Notes',
            self::Absences => 'Absences',
            self::Logins => 'Connexions à la plateforme',
        };
    }

    /** Un enseignant n'importe que ce qui relève de ses modules. */
    public function responsableOnly(): bool
    {
        return in_array($this, [self::Students, self::Logins], true);
    }
}
