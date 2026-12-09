<?php

namespace App\Filament\Employee\Pages;

use App\Filament\Auth\HrisLogin;
use Illuminate\Contracts\Support\Htmlable;

class Login extends HrisLogin
{
    public function getSubheading(): string|Htmlable|null
    {
        return 'Enter your work email to open your employee portal.';
    }
}
