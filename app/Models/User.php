<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function teachings(): HasMany
    {
        return $this->hasMany(Teaching::class, 'teacher_id');
    }

    public function isResponsable(): bool
    {
        return $this->role === UserRole::Responsable;
    }

    /** Un compte désactivé perd immédiatement l'accès au panneau. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }
}
