<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EntityPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function view(User $user, Entity $entity): bool
    {
        if ($user->hasGroupWideAccess()) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($entity->id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(RoleName::Owner->value);
    }

    public function update(User $user, Entity $entity): bool
    {
        if ($user->hasRole(RoleName::Owner->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($entity->id);
        }

        return false;
    }

    public function delete(User $user, Entity $entity): bool
    {
        return $user->hasRole(RoleName::Owner->value);
    }

    public function restore(User $user, Entity $entity): bool
    {
        return $user->hasRole(RoleName::Owner->value);
    }

    public function forceDelete(User $user, Entity $entity): bool
    {
        return $user->hasRole(RoleName::Owner->value);
    }

    public function manageSettings(User $user, Entity $entity): bool
    {
        if ($user->hasRole(RoleName::Owner->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($entity->id);
        }

        return false;
    }

    public function switchEntity(User $user): bool
    {
        return $user->hasGroupWideAccess();
    }
}
