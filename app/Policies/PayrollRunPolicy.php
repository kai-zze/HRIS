<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PayrollRunPolicy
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

    public function view(User $user, PayrollRun $payrollRun): bool
    {
        if ($user->hasGroupWideAccess()) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($payrollRun->entity_id);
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

    public function update(User $user, PayrollRun $payrollRun): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($payrollRun->entity_id) && $payrollRun->status === 'draft';
        }

        return false;
    }

    public function delete(User $user, PayrollRun $payrollRun): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($payrollRun->entity_id) && $payrollRun->status === 'draft';
        }

        return false;
    }

    public function approve(User $user, PayrollRun $payrollRun): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($payrollRun->entity_id) && $payrollRun->status === 'draft';
        }

        return false;
    }

    public function generatePayslips(User $user, PayrollRun $payrollRun): bool
    {
        return $this->view($user, $payrollRun);
    }

    public function exportBankFile(User $user, PayrollRun $payrollRun): bool
    {
        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        if ($user->hasRole(RoleName::HrAdmin->value)) {
            return $user->canAccessEntity($payrollRun->entity_id) && $payrollRun->status === 'approved';
        }

        return false;
    }
}
