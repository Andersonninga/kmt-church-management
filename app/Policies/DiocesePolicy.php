<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\User;

/**
 * Only KMT national administrators register and manage Dioceses.
 * A Diocese administrator may view their own Diocese and register Majimbo in it.
 */
class DiocesePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isNational() || $user->role === UserRole::DioceseAdmin;
    }

    public function view(User $user, Diocese $diocese): bool
    {
        return $user->coversDiocese($diocese);
    }

    public function create(User $user): bool
    {
        return $user->isNational();
    }

    /** Only the Diocese's own administrators edit its details; others view only. */
    public function update(User $user, Diocese $diocese): bool
    {
        return $user->ownsUnit($diocese);
    }

    public function toggleStatus(User $user, Diocese $diocese): bool
    {
        return $user->isNational();
    }

    public function uploadDocument(User $user, Diocese $diocese): bool
    {
        return $user->ownsUnit($diocese);
    }

    public function removeDocument(User $user, Diocese $diocese): bool
    {
        return $user->ownsUnit($diocese);
    }

    /** Register a new Jimbo under this Diocese. */
    public function createJimbo(User $user, Diocese $diocese): bool
    {
        return $diocese->is_active && $user->coversDiocese($diocese);
    }
}
