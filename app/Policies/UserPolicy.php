<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->assignableRoles() !== [];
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
        return $target->isPendingApproval() && $user->canApprove($target);
    }

    /**
     * Open the approval queue. Every unit leader has one — a Tawi leader can
     * confirm someone joining their own Tawi even though they may not assign
     * roles — so the list itself is scoped by approvableBy().
     */
    public function viewPendingApprovals(User $user): bool
    {
        return $user->canSignIn();
    }
}
