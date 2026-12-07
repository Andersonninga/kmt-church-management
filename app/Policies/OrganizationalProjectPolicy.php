<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalProject;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * KMT Baraza Kuu (Super/National Admin) can VIEW ALL projects, their
 * activities, and their income across every sector, but CANNOT edit, delete,
 * or modify projects belonging to Dioceses, Majimbo, or Matawi.
 * Each sector manages only its own projects.
 */
class OrganizationalProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, OrganizationalProject $project): bool
    {
        return OrganizationalProject::query()->visibleTo($user)->whereKey($project->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function manageForUnit(User $user, string $level, ?Model $unit): bool
    {
        return match ($level) {
            OrganizationalProject::LEVEL_NATIONAL => $user->isNational(),
            OrganizationalProject::LEVEL_DIOCESE => $user->role === UserRole::DioceseAdmin
                && $unit instanceof Diocese && User::sameId($user->diocese_id, $unit->id),
            OrganizationalProject::LEVEL_JIMBO => $user->role === UserRole::JimboAdmin
                && $unit instanceof Jimbo && User::sameId($user->jimbo_id, $unit->id),
            OrganizationalProject::LEVEL_TAWI => $user->role === UserRole::TawiAdmin
                && $unit instanceof Tawi && User::sameId($user->tawi_id, $unit->id),
            default => false,
        };
    }

    public function update(User $user, OrganizationalProject $project): bool
    {
        return $this->manageForUnit($user, $project->level, $project->projectable);
    }

    public function delete(User $user, OrganizationalProject $project): bool
    {
        return $this->manageForUnit($user, $project->level, $project->projectable);
    }

    public function manageEntries(User $user, OrganizationalProject $project): bool
    {
        return $this->manageForUnit($user, $project->level, $project->projectable);
    }
}
