<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AutoLoginSuperAdmin
{
    /**
     * Optionally log in as the configured demo Super Admin.
     *
     * This is strictly opt-in (HRIS_AUTO_LOGIN=true), local-only, and never
     * active during automated tests. Production requests must authenticate.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isEnabled()) {
            return $next($request);
        }

        try {
            $guard = Filament::auth();

            if (! $guard->check() && ! Auth::check()) {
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

            if ($request->is('admin/login') || $request->is('portal/login') || $request->is('login')) {
                return redirect($request->is('portal*') ? '/portal' : '/admin');
            }
        } catch (\Throwable $e) {
            Log::error('[AutoLogin] Failed to establish demo session', [
                'message' => $e->getMessage(),
            ]);
        }

        return $next($request);
    }

    private function isEnabled(): bool
    {
        return (bool) config('hris.auto_login')
            && app()->environment('local')
            && ! app()->runningUnitTests();
    }
}
