<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RoleName: string implements HasColor, HasLabel
{
    case SuperAdmin = 'Super Admin';
    case Owner = 'Owner';
    case HrAdmin = 'HR Admin';
    case Employee = 'Employee';
    case AttendanceKiosk = 'Attendance Kiosk';

    public function getLabel(): string
    {
        return $this->value;
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::SuperAdmin => 'primary',
            self::Owner => 'warning',
            self::HrAdmin => 'info',
            self::Employee => 'gray',
            self::AttendanceKiosk => 'success',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Full access across all group companies, settings, and audit logs.',
            self::Owner => 'Read-only executive access across all group companies, dashboards, and reports.',
            self::HrAdmin => 'Manages employees, attendance, leave, payroll, recruitment, performance, and training for their assigned entity.',
            self::Employee => 'Self-service access to own profile, DTR, leave requests, and payslips.',
            self::AttendanceKiosk => 'Dedicated front-desk QR scanner access for recording employee time-in and time-out.',
        };
    }
}
