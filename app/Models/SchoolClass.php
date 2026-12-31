<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_demo' => 'boolean',
        ];
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function teachings(): HasMany
    {
        return $this->hasMany(Teaching::class);
    }

    /** Un enseignant ne voit que les classes où il enseigne. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->isResponsable()) {
            $query->whereHas('teachings', fn (Builder $q) => $q->where('teacher_id', $user->id));
        }
    }
}
