<?php

namespace App\Filament\Employee\Pages;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class Login extends BaseLogin
{
    #[Unexposed]
    public function hasLogo(): bool
    {
        return false;
    }

    public function getHeading(): string|Htmlable
    {
        return 'Employee Sign In';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Sign in with your work email to view your DTR, QR badge, leave credits, and payslips.';
    }
}
