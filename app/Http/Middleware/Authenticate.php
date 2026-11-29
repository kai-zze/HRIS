<?php

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate as BaseAuthenticate;

class Authenticate extends BaseAuthenticate
{
    /**
     * Authenticate the user, optionally auto-logging in the demo Super Admin.
     *
     * The bypass is opt-in (HRIS_AUTO_LOGIN=true), local-only, and disabled
     * during automated tests.
     */
    protected function authenticate($request, array $guards): void
    {
        AutoLoginSuperAdmin::ensureDemoSession();

        parent::authenticate($request, $guards);
    }
}
