<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DepartmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function view(User $user, Department $department): bool
    {
        return $user->hasAnyRole([
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]) && $user->canAccessEntity($department->entity_id);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function update(User $user, Department $department): bool
    {
        if ($user->hasRole(RoleName::Owner->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($department->entity_id);
        }

        return false;
    }

    public function delete(User $user, Department $department): bool
    {
        if ($user->hasRole(RoleName::Owner->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($department->entity_id);
        }

        return false;
    }

    public function restore(User $user, Department $department): bool
    {
        return $this->delete($user, $department);
    }

    public function forceDelete(User $user, Department $department): bool
    {
        return $user->hasRole(RoleName::Owner->value);
    }
}
