<?php

namespace App\Filament\Pages;

use App\Enums\RoleName;
use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\Auth;

class Dashboard extends BaseDashboard
{
    public static function canAccess(): bool
    {
        $user = Auth::user();

        if ($user instanceof User && $user->hasRole(RoleName::AttendanceKiosk->value)) {
            return false;
        }

        return true;
    }

    public function mount(): void
    {
        $user = Auth::user();

        if ($user instanceof User && $user->hasRole(RoleName::AttendanceKiosk->value)) {
            $this->redirect(Attendance::getUrl());
        }
    }
}
