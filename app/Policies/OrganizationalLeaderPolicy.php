<?php

namespace App\Policies;

use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalLeader;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class OrganizationalLeaderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, OrganizationalLeader $leader): bool
    {
        return OrganizationalLeader::query()->visibleTo($user)->whereKey($leader->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Only the owning level/unit manages its leaders; higher levels view only. */
    public function manageForUnit(User $user, string $level, ?Model $unit): bool
    {
        return match ($level) {
            OrganizationalLeader::LEVEL_NATIONAL => $user->isNational(),
            OrganizationalLeader::LEVEL_DIOCESE => $unit instanceof Diocese && $user->ownsUnit($unit),
            OrganizationalLeader::LEVEL_JIMBO => $unit instanceof Jimbo && $user->ownsUnit($unit),
            OrganizationalLeader::LEVEL_TAWI => $unit instanceof Tawi && $user->ownsUnit($unit),
            default => false,
        };
    }

    public function update(User $user, OrganizationalLeader $leader): bool
    {
        return $this->manageForUnit($user, $leader->level, $leader->leaderable);
    }

    public function delete(User $user, OrganizationalLeader $leader): bool
    {
        return $this->manageForUnit($user, $leader->level, $leader->leaderable);
    }
}
