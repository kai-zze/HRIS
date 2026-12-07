<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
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
        if (! static::isEnabled()) {
            return $next($request);
        }

        try {
            static::ensureDemoSession();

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

    /**
     * Authenticate the configured local demo user once per session.
     */
    public static function ensureDemoSession(): void
    {
        if (! static::isEnabled()) {
            return;
        }

        $guard = Filament::auth();

        if ($guard->check()) {
            return;
        }

        $email = (string) config('hris.auto_login_email');

        if (blank($email)) {
            return;
        }

        $user = User::withTrashed()->where('email', $email)->first();

        if ($user?->trashed()) {
            $user->restore();
        }

        if (! $user) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => function_exists('fake') ? fake()->name() : 'System Administrator',
                    'password' => Hash::make('Password123!'),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            if (Role::query()->where('name', RoleName::SuperAdmin->value)->exists()) {
                $user->syncRoles([RoleName::SuperAdmin->value]);
            }
        }

        $guard->login($user, true);

        if (! Auth::hasUser()) {
            Auth::setUser($user);
        }
    }

    public static function isEnabled(): bool
    {
        return (bool) config('hris.auto_login')
            && app()->environment('local')
            && ! app()->runningUnitTests();
    }
}
