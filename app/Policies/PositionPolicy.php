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
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function view(User $user, Position $position): bool
    {
        return $user->hasAnyRole([
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]) && $user->canAccessEntity($position->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function update(User $user, Position $position): bool
    {
        if ($user->hasRole(RoleName::Owner->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($position->entity_id);
        }

        return false;
    }

    public function delete(User $user, Position $position): bool
    {
        if ($user->hasRole(RoleName::Owner->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($position->entity_id);
        }

        return false;
    }

    public function restore(User $user, Position $position): bool
    {
        return $this->delete($user, $position);
    }

    public function forceDelete(User $user, Position $position): bool
    {
        return $user->hasRole(RoleName::Owner->value);
    }
}
