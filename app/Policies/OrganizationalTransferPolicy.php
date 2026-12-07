<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\OrganizationalTransfer;
use App\Models\User;

/**
 * Approval rules:
 *  - Jimbo → another Diocese ............ national administrators only
 *  - Tawi  → Jimbo in ANOTHER Diocese ... national administrators only
 *  - Tawi  → Jimbo in the SAME Diocese .. that Diocese's administrator or national
 * Nobody may approve a request they submitted themselves (except Super Admin).
 */
class OrganizationalTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // list is always scoped by OrganizationalTransfer::visibleTo()
    }

    public function view(User $user, OrganizationalTransfer $transfer): bool
    {
        return OrganizationalTransfer::query()->visibleTo($user)->whereKey($transfer->getKey())->exists();
    }

    public function approve(User $user, OrganizationalTransfer $transfer): bool
    {
        if (! $transfer->isPending()) {
            return false;
        }

        if (User::sameId($transfer->requested_by, $user->id) && ! $user->isSuperAdmin()) {
            return false;
        }

        if ($user->isNational()) {
            return true;
        }

        return ! $transfer->isJimboTransfer()
            && $user->role === UserRole::DioceseAdmin
            && $transfer->isWithinOneDiocese()
            && User::sameId($transfer->from_diocese_id, $user->diocese_id);
    }

    public function reject(User $user, OrganizationalTransfer $transfer): bool
    {
        return $this->approve($user, $transfer);
    }

    public function cancel(User $user, OrganizationalTransfer $transfer): bool
    {
        return $transfer->isPending()
            && (User::sameId($transfer->requested_by, $user->id) || $user->isNational());
    }
}
