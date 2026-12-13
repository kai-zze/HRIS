<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum IdCardType: string implements HasColor, HasLabel
{
    case Employee = 'employee';
    case Hr = 'hr';

    public function getLabel(): string
    {
        return match ($this) {
            self::Employee => 'Employee ID',
            self::Hr => 'HR ID',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Employee => 'gray',
            self::Hr => 'warning',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Employee => 'EMPLOYEE',
            self::Hr => 'HR STAFF',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Employee => 'Standard employee identification card with attendance and public verification QR.',
            self::Hr => 'Privileged HR identification card with a distinct design and public verification QR.',
        };
    }
}
