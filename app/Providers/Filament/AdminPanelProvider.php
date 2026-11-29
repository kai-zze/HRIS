<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\AttendanceTrendChartWidget;
use App\Filament\Widgets\DocumentExpiryWidget;
use App\Filament\Widgets\EntityHeadcountStatsWidget;
use App\Filament\Widgets\EntityOverviewTableWidget;
use App\Filament\Widgets\HeadcountDistributionChartWidget;
use App\Filament\Widgets\LeaveCalendarWidget;
use App\Filament\Widgets\MonthlyPayrollExpensesChartWidget;
use App\Filament\Widgets\TopPerformersLeaderboardWidget;
use App\Providers\Filament\Concerns\ConfiguresHrisPanel;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Support\Facades\Blade;

class AdminPanelProvider extends PanelProvider
{
    use ConfiguresHrisPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureHrisPanel($panel)
            ->default()
            ->id('admin')
            ->path('admin')
            ->navigationGroups([
                NavigationGroup::make('Core HR'),
                NavigationGroup::make('Recruitment & Talent'),
                NavigationGroup::make('Performance & Growth'),
                NavigationGroup::make('Discipline & Employee Relations'),
                NavigationGroup::make('Time & Attendance'),
                NavigationGroup::make('Leave Management'),
                NavigationGroup::make('Organization'),
                NavigationGroup::make('Access Control'),
            ])
            ->userMenuItems([
                MenuItem::make()
                    ->label('Employee Portal')
                    ->icon('heroicon-o-user')
                    ->url(fn (): string => url('/portal')),
            ])
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => Blade::render('@livewire(\'entity-switcher\')'),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                EntityHeadcountStatsWidget::class,
                EntityOverviewTableWidget::class,
                DocumentExpiryWidget::class,
                LeaveCalendarWidget::class,
                TopPerformersLeaderboardWidget::class,
                HeadcountDistributionChartWidget::class,
                MonthlyPayrollExpensesChartWidget::class,
                AttendanceTrendChartWidget::class,
            ]);
    }
}
