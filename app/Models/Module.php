<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'coefficient' => 'float',
        ];
    }

    public function teachings(): HasMany
    {
        return $this->hasMany(Teaching::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    /** Modules enseignés dans les classes accessibles à l'utilisateur. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->isResponsable()) {
            $query->whereHas('teachings', fn (Builder $q) => $q->where('teacher_id', $user->id));
        }
    }
}
