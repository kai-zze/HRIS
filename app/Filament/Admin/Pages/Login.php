<?php

namespace App\Filament\Admin\Pages;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Components\Attributes\Unexposed;

class Login extends BaseLogin
{
    #[Unexposed]
    public function hasLogo(): bool
    {
        return false;
    }
}
