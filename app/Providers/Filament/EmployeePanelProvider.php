<?php

namespace App\Providers\Filament;

use App\Enums\RoleName;
use App\Filament\Auth\HrisRequestPasswordReset;
use App\Filament\Employee\Pages\Login as EmployeeLogin;
use App\Models\User;
use App\Providers\Filament\Concerns\ConfiguresHrisPanel;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class EmployeePanelProvider extends PanelProvider
{
    use ConfiguresHrisPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureHrisPanel($panel)
            ->id('portal')
            ->path('portal')
            ->login(EmployeeLogin::class)
            ->passwordReset(HrisRequestPasswordReset::class)
            ->navigationGroups([
                NavigationGroup::make('My Self-Service'),
                NavigationGroup::make('My Attendance & Leave'),
                NavigationGroup::make('Company Info'),
            ])
            ->userMenuItems([
                MenuItem::make()
                    ->label(function (): string {
                        $user = auth()->user();
                        if (! $user instanceof User) {
                            return 'Account';
                        }
                        $role = $user->getRoleNames()->first() ?? 'Employee';
                        $entity = $user->entity?->short_name;

                        return $entity ? "Role: {$role} ({$entity})" : "Role: {$role}";
                    })
                    ->icon('heroicon-o-identification')
                    ->url(fn (): string => url('/portal/my-profile')),
                MenuItem::make()
                    ->label('Admin / HR Panel')
                    ->icon('heroicon-o-shield-check')
                    ->url(fn (): string => url('/admin'))
                    ->visible(fn (): bool => auth()->user()?->hasAnyRole([
                        RoleName::SuperAdmin->value,
                        RoleName::Owner->value,
                        RoleName::HrAdmin->value,
                    ])),
            ])
            ->discoverResources(in: app_path('Filament/Employee/Resources'), for: 'App\Filament\Employee\Resources')
            ->discoverPages(in: app_path('Filament/Employee/Pages'), for: 'App\Filament\Employee\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Employee/Widgets'), for: 'App\Filament\Employee\Widgets');
    }
}
