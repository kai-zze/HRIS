<?php

namespace App\Providers\Filament;

use App\Enums\RoleName;
use App\Filament\Employee\Widgets\EmployeeAnnouncementsWidget;
use App\Filament\Employee\Widgets\EmployeeLeaveStatsWidget;
use App\Filament\Employee\Widgets\EmployeeRecentDtrWidget;
use App\Filament\Employee\Widgets\EmployeeWelcomeWidget;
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
            ->navigationGroups([
                NavigationGroup::make('My Self-Service'),
                NavigationGroup::make('My Attendance & Leave'),
                NavigationGroup::make('Company Info'),
            ])
            ->userMenuItems([
                MenuItem::make()
                    ->label('Admin / HR Panel')
                    ->icon('heroicon-o-shield-check')
                    ->url(fn (): string => url('/admin'))
                    ->visible(fn (): bool => auth()->user()?->hasAnyRole([
                        RoleName::SuperAdmin->value,
                        RoleName::HrAdmin->value,
                        RoleName::Manager->value,
                    ])),
            ])
            ->discoverResources(in: app_path('Filament/Employee/Resources'), for: 'App\Filament\Employee\Resources')
            ->discoverPages(in: app_path('Filament/Employee/Pages'), for: 'App\Filament\Employee\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Employee/Widgets'), for: 'App\Filament\Employee\Widgets')
            ->widgets([
                EmployeeWelcomeWidget::class,
                EmployeeLeaveStatsWidget::class,
                EmployeeRecentDtrWidget::class,
                EmployeeAnnouncementsWidget::class,
            ]);
    }
}
