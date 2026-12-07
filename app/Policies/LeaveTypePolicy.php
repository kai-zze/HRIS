<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class LeaveTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::HrAdmin->value,
            RoleName::Manager->value,
            RoleName::Employee->value,
        ]);
    }

    public function view(User $user, LeaveType $leaveType): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        return $user->entity_id === $leaveType->entity_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function update(User $user, LeaveType $leaveType): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->entity_id === $leaveType->entity_id;
        }

        return false;
    }

    public function delete(User $user, LeaveType $leaveType): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->entity_id === $leaveType->entity_id;
        }

        return false;
    }

    public function restore(User $user, LeaveType $leaveType): bool
    {
        return $this->delete($user, $leaveType);
    }

    public function forceDelete(User $user, LeaveType $leaveType): bool
    {
        return $user->hasRole(RoleName::SuperAdmin->value);
    }
}
