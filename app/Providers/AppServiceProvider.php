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
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Entity::class, EntityPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Position::class, PositionPolicy::class);
        Gate::policy(LeaveType::class, LeaveTypePolicy::class);
        Gate::policy(PayrollRun::class, PayrollRunPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        Gate::define('view-all-entities', fn (User $user) => $user->hasRole(RoleName::SuperAdmin->value));
        Gate::define('switch-entity', fn (User $user) => $user->hasRole(RoleName::SuperAdmin->value));
        Gate::define('manage-users-cross-entity', fn (User $user) => $user->hasRole(RoleName::SuperAdmin->value));
        Gate::define('view-cross-entity-reports', fn (User $user) => $user->hasRole(RoleName::SuperAdmin->value));
        Gate::define('manage-entity-settings', function (User $user, ?int $entityId = null) {
            if ($user->hasRole(RoleName::SuperAdmin->value)) {
                return true;
            }
            if ($user->hasRole(RoleName::HrAdmin->value)) {
                return $entityId === null || $user->entity_id === $entityId;
            }
            return false;
        });
        Gate::define('view-entity-dashboard', function (User $user, ?int $entityId = null) {
            if ($user->hasRole(RoleName::SuperAdmin->value)) {
                return true;
            }
            if ($user->hasRole(RoleName::HrAdmin->value)) {
                return $entityId === null || $user->entity_id === $entityId;
            }
            if ($user->hasRole(RoleName::Manager->value)) {
                return $entityId === null || $user->entity_id === $entityId;
            }
            return false;
        });

        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User && (! $event->user->last_login_at || $event->user->last_login_at->lt(now()->subMinutes(5)))) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        $this->applyPersistedSettings();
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
