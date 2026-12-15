<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Tawi;
use App\Models\User;

/**
 * Jimbo administrators (and those above them) manage Matawi in their Jimbo.
 * A Tawi administrator may view and update their own Tawi's information,
 * but cannot change its status, parent or registration number.
 */
class TawiPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // list is always scoped by Tawi::visibleTo()
    }

    public function view(User $user, Tawi $tawi): bool
    {
        return $user->coversTawi($tawi);
    }

    /** Only the Tawi's own administrators edit its details; others view only. */
    public function update(User $user, Tawi $tawi): bool
    {
        return $user->ownsUnit($tawi);
    }

    public function toggleStatus(User $user, Tawi $tawi): bool
    {
        return $this->managesFromAbove($user, $tawi);
    }

    public function uploadDocument(User $user, Tawi $tawi): bool
    {
        return $user->ownsUnit($tawi);
    }

    public function removeDocument(User $user, Tawi $tawi): bool
    {
        return $user->ownsUnit($tawi);
    }

    public function viewRecords(User $user, Tawi $tawi): bool
    {
        return $user->coversTawi($tawi);
    }

    /** Request moving this Tawi to another Jimbo. */
    public function requestTransfer(User $user, Tawi $tawi): bool
    {
        return $tawi->is_active && $this->managesFromAbove($user, $tawi);
    }

    private function managesFromAbove(User $user, Tawi $tawi): bool
    {
        return $user->role !== UserRole::TawiAdmin && $user->coversTawi($tawi);
    }
}
