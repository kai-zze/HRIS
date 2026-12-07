<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Position;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PositionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::HrAdmin->value,
            RoleName::Manager->value,
        ]);
    }

    public function view(User $user, Position $position): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        return $user->entity_id === $position->entity_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function update(User $user, Position $position): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->entity_id === $position->entity_id;
        }

        return false;
    }

    public function delete(User $user, Position $position): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->entity_id === $position->entity_id;
        }

        return false;
    }

    public function restore(User $user, Position $position): bool
    {
        return $this->delete($user, $position);
    }

    public function forceDelete(User $user, Position $position): bool
    {
        return $user->hasRole(RoleName::SuperAdmin->value);
    }
}
