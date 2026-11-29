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

            if (! $guard->check()) {
                $email = (string) config('hris.auto_login_email', 'aprilennevargas09@gmail.com');
                $user = User::query()->where('email', $email)->first();

                if (! $user) {
                    $user = User::query()->firstOrCreate(
                        ['email' => $email],
                        [
                            'name' => 'April Enne Vargas',
                            'password' => \Illuminate\Support\Facades\Hash::make('Password123!'),
                            'is_active' => true,
                            'email_verified_at' => now(),
                        ]
                    );

                    if (class_exists(\Spatie\Permission\Models\Role::class) && \Spatie\Permission\Models\Role::where('name', \App\Enums\RoleName::SuperAdmin->value)->exists()) {
                        $user->syncRoles([\App\Enums\RoleName::SuperAdmin->value]);
                    }
                }

                if ($user) {
                    Auth::login($user, true);
                    $guard->login($user, true);
                    $guard->setUser($user);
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
