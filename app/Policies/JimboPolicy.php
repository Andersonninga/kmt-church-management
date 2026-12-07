<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Jimbo;
use App\Models\User;

/**
 * Diocese administrators manage the Majimbo of their own Diocese.
 * Jimbo administrators may view their Jimbo and register Matawi in it.
 */
class JimboPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role !== UserRole::TawiAdmin;
    }

    public function view(User $user, Jimbo $jimbo): bool
    {
        return $user->coversJimbo($jimbo);
    }

    /** Parent-level (Diocese or national) administrators manage Jimbo details. */
    public function update(User $user, Jimbo $jimbo): bool
    {
        return $this->managesFromAbove($user, $jimbo);
    }

    public function toggleStatus(User $user, Jimbo $jimbo): bool
    {
        return $this->managesFromAbove($user, $jimbo);
    }

    public function uploadDocument(User $user, Jimbo $jimbo): bool
    {
        return $this->managesFromAbove($user, $jimbo);
    }

    public function removeDocument(User $user, Jimbo $jimbo): bool
    {
        return $this->managesFromAbove($user, $jimbo);
    }

    public function createTawi(User $user, Jimbo $jimbo): bool
    {
        return $jimbo->is_active && $user->coversJimbo($jimbo);
    }

    /** Request moving this Jimbo to another Diocese. */
    public function requestTransfer(User $user, Jimbo $jimbo): bool
    {
        return $jimbo->is_active && $this->managesFromAbove($user, $jimbo);
    }

    private function managesFromAbove(User $user, Jimbo $jimbo): bool
    {
        return $user->isNational()
            || ($user->role === UserRole::DioceseAdmin && User::sameId($user->diocese_id, $jimbo->diocese_id));
    }
}
