<?php

namespace App\Models;

use App\Enums\RiskFactor;
use Illuminate\Database\Eloquent\Model;

class RiskRule extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'factor' => RiskFactor::class,
            'start_threshold' => 'float',
            'critical_threshold' => 'float',
            'is_active' => 'boolean',
        ];
    }
}
