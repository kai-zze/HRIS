<?php

namespace App\Providers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\Position;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Policies\DepartmentPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\EntityPolicy;
use App\Policies\PositionPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        $this->applyPersistedSettings();
    }

    private function applyPersistedSettings(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            $settings = Setting::allKeyed();

            config([
                'hris.work_days_per_year' => (int) ($settings['work_days_per_year'] ?? config('hris.work_days_per_year')),
                'hris.standard_daily_hours' => (float) ($settings['standard_daily_hours'] ?? config('hris.standard_daily_hours')),
                'hris.thirteenth_month_tax_exempt_cap' => (float) ($settings['thirteenth_month_tax_exempt_cap'] ?? config('hris.thirteenth_month_tax_exempt_cap')),
            ]);
        } catch (Throwable) {
            // Database not ready (e.g. during install/migrations).
        }
    }
}
