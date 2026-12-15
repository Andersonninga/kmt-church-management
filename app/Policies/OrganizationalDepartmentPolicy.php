<?php

namespace App\Policies;

use App\Models\Diocese;
use App\Models\Jimbo;
use App\Models\OrganizationalDepartment;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class OrganizationalDepartmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, OrganizationalDepartment $department): bool
    {
        return OrganizationalDepartment::query()->visibleTo($user)->whereKey($department->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Only the owning level/unit manages its departments; higher levels view only. */
    public function manageForUnit(User $user, string $level, ?Model $unit): bool
    {
        return match ($level) {
            OrganizationalDepartment::LEVEL_NATIONAL => $user->isNational(),
            OrganizationalDepartment::LEVEL_DIOCESE => $unit instanceof Diocese && $user->ownsUnit($unit),
            OrganizationalDepartment::LEVEL_JIMBO => $unit instanceof Jimbo && $user->ownsUnit($unit),
            OrganizationalDepartment::LEVEL_TAWI => $unit instanceof Tawi && $user->ownsUnit($unit),
            default => false,
        };
    }

    public function update(User $user, OrganizationalDepartment $department): bool
    {
        return $this->manageForUnit($user, $department->level, $department->departmentable);
    }

    public function delete(User $user, OrganizationalDepartment $department): bool
    {
        return $this->manageForUnit($user, $department->level, $department->departmentable);
    }
}
