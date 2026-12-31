<?php

namespace App\Models;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskAlert extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => AlertType::class,
            'previous_level' => RiskLevel::class,
            'level' => RiskLevel::class,
            'status' => AlertStatus::class,
            'previous_score' => 'float',
            'score' => 'float',
            'raised_on' => 'date',
            'handled_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(RiskAssessment::class, 'risk_assessment_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->isResponsable()) {
            $query->whereHas('student', fn (Builder $q) => $q->visibleTo($user));
        }
    }
}
