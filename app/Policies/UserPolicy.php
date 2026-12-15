<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->assignableRoles() !== [];
    }

    public function update(User $user, User $target): bool
    {
        return $user->canManageUser($target);
    }

    /** Act on a self-registration that is still waiting for a decision. */
    public function approve(User $user, User $target): bool
    {
        return $target->isPendingApproval() && $user->canManageUser($target);
    }

    public function delete(User $user, User $target): bool
    {
        return $user->canDeleteUser($target);
    }

    public function toggleStatus(User $user, User $target): bool
    {
        return ! $target->is($user) && ($user->canManageUser($target) || $user->canDeleteUser($target));
    }

    public function sendPasswordReset(User $user, User $target): bool
    {
        return ! $target->is($user) && ($user->canManageUser($target) || $user->canDeleteUser($target));
    }
}
