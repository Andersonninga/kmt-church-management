<?php

namespace App\Policies;

use App\Models\ChurchService;
use App\Models\Jimbo;
use App\Models\Tawi;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ChurchServicePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ChurchService $service): bool
    {
        return ChurchService::query()->visibleTo($user)->whereKey($service->getKey())->exists();
    }

    /** Only Jimbo and Tawi administrators record services (for their own unit). */
    public function create(User $user): bool
    {
        return $user->recordsForOwnUnit();
    }

    /** Only the owning Jimbo/Tawi manages its services; higher levels view only. */
    public function manageForUnit(User $user, string $level, ?Model $unit): bool
    {
        return match ($level) {
            ChurchService::LEVEL_JIMBO => $unit instanceof Jimbo && $user->ownsUnit($unit),
            ChurchService::LEVEL_TAWI => $unit instanceof Tawi && $user->ownsUnit($unit),
            default => false,
        };
    }

    public function update(User $user, ChurchService $service): bool
    {
        return $this->manageForUnit($user, $service->level, $service->serviceable);
    }

    public function delete(User $user, ChurchService $service): bool
    {
        return $this->manageForUnit($user, $service->level, $service->serviceable);
    }
}
