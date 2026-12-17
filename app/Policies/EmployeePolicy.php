<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function view(User $user, Employee $employee): bool
    {
        if ($user->hasGroupWideAccess()) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($employee->entity_id);
        }

        if ($user->hasRole(RoleName::Employee->value)) {
            return $this->isSelf($user, $employee);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::HrAdmin->value,
        ]);
    }

    public function update(User $user, Employee $employee): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($employee->entity_id);
        }

        if ($user->hasRole(RoleName::Employee->value)) {
            return $this->isSelf($user, $employee);
        }

        return false;
    }

    public function delete(User $user, Employee $employee): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($employee->entity_id);
        }

        return false;
    }

    public function restore(User $user, Employee $employee): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($employee->entity_id);
        }

        return false;
    }

    public function forceDelete(User $user, Employee $employee): bool
    {
        return $user->hasRole(RoleName::SuperAdmin->value);
    }

    public function viewSalary(User $user, Employee $employee): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($employee->entity_id);
        }

        return false;
    }

    public function manageDocuments(User $user, Employee $employee): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($employee->entity_id);
        }

        if ($user->hasRole(RoleName::Employee->value)) {
            return $this->isSelf($user, $employee);
        }

        return false;
    }

    public function viewPerformance(User $user, Employee $employee): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($employee->entity_id);
        }

        if ($user->hasRole(RoleName::Employee->value)) {
            return $this->isSelf($user, $employee);
        }

        return false;
    }

    private function isSelf(User $user, Employee $employee): bool
    {
        return $user->employeeProfile()?->id === $employee->id;
    }
}
