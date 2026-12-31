<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Ressources d'administration réservées au responsable pédagogique. */
abstract class ResponsableOnlyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isResponsable();
    }

    public function view(User $user, Model $model): bool
    {
        return $user->isResponsable();
    }

    public function create(User $user): bool
    {
        return $user->isResponsable();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->isResponsable();
    }

    public function delete(User $user, Model $model): bool
    {
        // Un responsable ne peut pas supprimer son propre compte.
        return $user->isResponsable() && ! $user->is($model);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
