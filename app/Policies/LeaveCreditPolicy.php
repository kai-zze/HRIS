<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\LeaveCredit;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class LeaveCreditPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function view(User $user, LeaveCredit $leaveCredit): bool
    {
        if ($user->hasRole(RoleName::Owner->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($leaveCredit->employee?->entity_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function update(User $user, LeaveCredit $leaveCredit): bool
    {
        return $this->view($user, $leaveCredit);
    }

    public function delete(User $user, LeaveCredit $leaveCredit): bool
    {
        return $this->view($user, $leaveCredit);
    }

    public function restore(User $user, LeaveCredit $leaveCredit): bool
    {
        return $this->delete($user, $leaveCredit);
    }

    public function forceDelete(User $user, LeaveCredit $leaveCredit): bool
    {
        return $user->hasRole(RoleName::Owner->value);
    }
}
