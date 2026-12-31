<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskSetting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'count_justified_absences' => 'boolean',
            'vigilance_rule' => 'boolean',
        ];
    }

    /** Ligne unique de paramètres, créée avec les valeurs par défaut de la base. */
    public static function current(): self
    {
        return self::query()->first() ?? self::query()->create()->refresh();
    }
}
