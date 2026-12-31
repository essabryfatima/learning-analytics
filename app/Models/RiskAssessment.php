<?php

namespace App\Models;

use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskAssessment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'assessed_on' => 'date',
            'score' => 'float',
            'coverage' => 'float',
            'level' => RiskLevel::class,
            'indicators' => 'array',
            'factors' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
