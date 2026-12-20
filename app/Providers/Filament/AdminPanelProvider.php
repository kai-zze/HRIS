<?php

namespace App\Providers\Filament;

use App\Enums\RoleName;
use App\Filament\Admin\Pages\Login as AdminLogin;
use App\Filament\Auth\HrisRequestPasswordReset;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\EditProfile;
use App\Filament\Pages\Register;
use App\Models\User;
use App\Providers\Filament\Concerns\ConfiguresHrisPanel;
use Filament\Actions\Action;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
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
            ->login(AdminLogin::class)
            ->registration(config('hris.registration_enabled') ? Register::class : null)
            ->passwordReset(HrisRequestPasswordReset::class)
            ->profile(EditProfile::class, isSimple: false)
            ->navigation(fn (): bool => ! (auth()->user()?->hasRole(RoleName::AttendanceKiosk->value) ?? false))
            ->navigationGroups([
                NavigationGroup::make('Core HR')
                    ->icon('heroicon-o-users')
                    ->collapsible(),
                NavigationGroup::make('Organization')
                    ->icon('heroicon-o-building-office-2')
                    ->collapsed(),
                NavigationGroup::make('Time & Leave')
                    ->icon('heroicon-o-clock')
                    ->collapsible(),
                NavigationGroup::make('Payroll & Compensation')
                    ->icon('heroicon-o-banknotes')
                    ->collapsible(),
                NavigationGroup::make('Performance & Training')
                    ->icon('heroicon-o-chart-bar-square')
                    ->collapsed(),
                NavigationGroup::make('Recruitment')
                    ->icon('heroicon-o-user-plus')
                    ->collapsed(),
                NavigationGroup::make('System & Compliance')
                    ->icon('heroicon-o-shield-check')
                    ->collapsed(),
                NavigationGroup::make('Settings')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(),
            ])
            ->userMenuItems([
                'profile' => fn (Action $action): Action => $action->hidden(),
                MenuItem::make()
                    ->label(function (): string {
                        $user = auth()->user();
                        if (! $user instanceof User) {
                            return 'My Profile';
                        }
                        $role = $user->getRoleNames()->first() ?? 'User';
                        $entity = $user->entity?->short_name;

                        return $entity ? "My Profile ({$role} · {$entity})" : "My Profile ({$role})";
                    })
                    ->icon('heroicon-o-user-circle')
                    ->url(fn (): string => url('/admin/profile')),
                MenuItem::make()
                    ->label('Employee Portal')
                    ->icon('heroicon-o-user')
                    ->url(fn (): string => url('/portal'))
                    ->visible(fn (): bool => auth()->user() instanceof User && auth()->user()->employeeProfile() !== null),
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
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets');
    }
}
