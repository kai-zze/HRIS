<?php

namespace App\Http\Middleware;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate as BaseAuthenticate;
use Illuminate\Support\Facades\Auth;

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
        if ($this->autoLoginEnabled()) {
            $guard = Filament::auth();

            if (! $guard->check() && ! Auth::check()) {
                $user = User::query()
                    ->where('email', (string) config('hris.auto_login_email'))
                    ->first();

                if ($user) {
                    Auth::login($user, true);
                    if (method_exists($guard, 'login')) {
                        $guard->login($user, true);
                    }
                }
            }
        }

        parent::authenticate($request, $guards);
    }

    private function autoLoginEnabled(): bool
    {
        return (bool) config('hris.auto_login')
            && app()->environment('local')
            && ! app()->runningUnitTests();
    }
}
