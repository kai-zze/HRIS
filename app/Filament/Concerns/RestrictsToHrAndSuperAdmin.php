<?php

namespace App\Filament\Concerns;

use App\Enums\RoleName;
use Illuminate\Support\Facades\Auth;

trait RestrictsToHrAndSuperAdmin
{
    /**
     * Restrict resource or page access to Owner and HR Admin roles.
     */
    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user?->hasAnyRole([
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]) ?? false;
    }
}
