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
}
