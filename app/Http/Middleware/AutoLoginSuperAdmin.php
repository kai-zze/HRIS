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
                $email = (string) config('hris.auto_login_email');
                $user = User::query()->where('email', $email)->first();

                if ($user) {
                    Auth::login($user, true);
                    if (method_exists($guard, 'login')) {
                        $guard->login($user, true);
                    }
                }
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
