<?php

namespace App\Filament\Concerns;

use App\Enums\RoleName;
use Illuminate\Support\Facades\Auth;

trait RestrictsToHrAndSuperAdmin
{
    /**
     * Restrict resource or page access to Super Admin and HR Admin roles.
     */
    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user?->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::HrAdmin->value,
        ]) ?? false;
    }
}
