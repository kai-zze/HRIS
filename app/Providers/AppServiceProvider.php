<?php

namespace App\Providers;

use App\Enums\RoleName;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\LeaveType;
use App\Models\PayrollRun;
use App\Models\Position;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Policies\DepartmentPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\EntityPolicy;
use App\Policies\LeaveTypePolicy;
use App\Policies\PayrollRunPolicy;
use App\Policies\PositionPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Services\EntityContextService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Events\Login;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Resolve the active entity once per request instead of re-querying it
        // from every panel component (brand logo, switcher, widgets, resources).
        $this->app->singleton(EntityContextService::class);

        // On Windows, PHP's rename() fails with "Access is denied" when the
        // destination file is locked by another process (antivirus, OneDrive, etc.).
        // We override Filesystem::replace() to fall back to copy+unlink on failure,
        // which is safe for Blade's compiled view writes.
        $this->app->extend(Filesystem::class, function (Filesystem $fs): Filesystem {
            return new class($fs) extends Filesystem
            {
                public function replace($path, $content, $mode = null): void
                {
                    clearstatcache(true, $path);
                    $path = realpath($path) ?: $path;
                    $tempPath = tempnam(dirname($path), basename($path));

                    if ($mode !== null) {
                        chmod($tempPath, $mode);
                    }

                    file_put_contents($tempPath, $content);

                    // Attempt atomic rename; fall back to copy+unlink on Windows lock errors.
                    if (! @rename($tempPath, $path)) {
                        copy($tempPath, $path);
                        @unlink($tempPath);
                    }
                }
            };
        });
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        if (filled($proxies = config('trustedproxy.proxies'))) {
            TrustProxies::at($proxies);
        }

        Gate::policy(Entity::class, EntityPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Position::class, PositionPolicy::class);
        Gate::policy(LeaveType::class, LeaveTypePolicy::class);
        Gate::policy(PayrollRun::class, PayrollRunPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        Gate::define('view-all-entities', fn (User $user) => $user->hasGroupWideAccess());
        Gate::define('switch-entity', fn (User $user) => $user->hasGroupWideAccess());
        Gate::define('manage-users-cross-entity', fn (User $user) => $user->hasRole(RoleName::Owner->value));
        Gate::define('view-cross-entity-reports', fn (User $user) => $user->hasGroupWideAccess());
        Gate::define('manage-entity-settings', function (User $user, ?int $entityId = null) {
            if ($user->hasRole(RoleName::Owner->value)) {
                return true;
            }
            if ($user->hasRole(RoleName::HrAdmin->value)) {
                return $entityId === null || $user->entity_id === $entityId;
            }

            return false;
        });
        Gate::define('view-entity-dashboard', function (User $user, ?int $entityId = null) {
            if ($user->hasGroupWideAccess()) {
                return true;
            }
            if ($user->hasRole(RoleName::HrAdmin->value)) {
                return $entityId === null || $user->entity_id === $entityId;
            }

            return false;
        });

        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            if (! $event->user->last_login_at || $event->user->last_login_at->lt(now()->subMinutes(5))) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }

            if (! app()->runningInConsole()) {
                $user = $event->user;
                $firstName = Str::of($user->name)->trim()->before(' ')->toString() ?: $user->name;
                $roleLabel = $user->getRoleNames()->first() ?? 'User';
                $entityName = $user->entity?->name;

                Notification::make()
                    ->title("Welcome back, {$firstName}!")
                    ->body($entityName
                        ? "You're signed in as {$roleLabel} at {$entityName}."
                        : "You're signed in as {$roleLabel}.")
                    ->success()
                    ->duration(5000)
                    ->send();
            }
        });

        $this->applyPersistedSettings();

        CreateRecord::disableCreateAnother();
    }

    private function applyPersistedSettings(): void
    {
        try {
            $settings = Setting::allKeyed();

            if ($settings === []) {
                return;
            }

            config([
                'hris.work_days_per_year' => (int) ($settings['work_days_per_year'] ?? config('hris.work_days_per_year')),
                'hris.standard_daily_hours' => (float) ($settings['standard_daily_hours'] ?? config('hris.standard_daily_hours')),
                'hris.thirteenth_month_tax_exempt_cap' => (float) ($settings['thirteenth_month_tax_exempt_cap'] ?? config('hris.thirteenth_month_tax_exempt_cap')),
            ]);
        } catch (Throwable) {
            // Database or cache not ready (e.g. during install/migrations).
        }
    }
}
