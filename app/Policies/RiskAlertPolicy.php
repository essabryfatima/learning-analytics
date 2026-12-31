<?php

namespace App\Policies;

use App\Models\RiskAlert;
use App\Models\User;

class RiskAlertPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RiskAlert $alert): bool
    {
        return RiskAlert::query()->visibleTo($user)->whereKey($alert->getKey())->exists();
    }

    /** Mettre à jour = assurer le suivi. Une alerte n'est jamais créée ni supprimée à la main. */
    public function update(User $user, RiskAlert $alert): bool
    {
        return $this->view($user, $alert);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, RiskAlert $alert): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
