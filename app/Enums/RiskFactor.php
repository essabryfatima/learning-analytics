<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * Facteurs mesurés par le moteur. La valeur de chaque cas est aussi le nom de
 * l'indicateur correspondant dans StudentIndicators.
 */
enum RiskFactor: string implements HasIcon, HasLabel
{
    case Average = 'average';
    case Attendance = 'attendance';
    case LoginRegularity = 'login_regularity';
    case GradeTrend = 'grade_trend';
    case LoginChange = 'login_change';
    case Inactivity = 'inactivity';

    public function getLabel(): string
    {
        return match ($this) {
            self::Average => 'Moyenne générale',
            self::Attendance => "Taux d'assiduité",
            self::LoginRegularity => 'Régularité des connexions',
            self::GradeTrend => 'Tendance des notes',
            self::LoginChange => 'Évolution des connexions',
            self::Inactivity => 'Inactivité sur la plateforme',
        };
    }

    public function unit(): string
    {
        return match ($this) {
            self::Average => '/20',
            self::Attendance, self::LoginRegularity, self::LoginChange => '%',
            self::GradeTrend => 'pt/30 j',
            self::Inactivity => 'j',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Average => 'heroicon-o-academic-cap',
            self::Attendance => 'heroicon-o-calendar-days',
            self::LoginRegularity => 'heroicon-o-signal',
            self::GradeTrend => 'heroicon-o-arrow-trending-down',
            self::LoginChange => 'heroicon-o-chart-bar',
            self::Inactivity => 'heroicon-o-clock',
        };
    }

    /** Vrai si une valeur élevée est défavorable. */
    public function higherIsWorse(): bool
    {
        return $this === self::Inactivity;
    }

    public function format(int|float|null $value): string
    {
        if ($value === null) {
            return 'Non mesuré';
        }

        $decimals = match ($this) {
            self::Average, self::GradeTrend => 2,
            self::Inactivity => 0,
            default => 1,
        };

        $sign = in_array($this, [self::GradeTrend, self::LoginChange], true) && $value > 0 ? '+' : '';
        // Espace insécable : l'unité ne passe jamais seule à la ligne.
        $separator = $this === self::Average ? '' : "\u{00A0}";

        return $sign.number_format($value, $decimals, ',', ' ').$separator.$this->unit();
    }
}
