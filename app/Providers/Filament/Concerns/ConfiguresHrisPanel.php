<?php

namespace App\Providers\Filament\Concerns;

use App\Enums\EntityCode;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\AutoLoginSuperAdmin;
use App\Services\EntityContextService;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

trait ConfiguresHrisPanel
{
    protected function configureHrisPanel(Panel $panel): Panel
    {
        return $panel
            ->darkMode(false)
            ->spa(hasPrefetching: true)
            ->unsavedChangesAlerts()
            ->brandName('')
            ->brandLogo(fn () => view('filament.admin.components.brand-logo'))
            ->brandLogoHeight('5.25rem')
            ->favicon(asset('favicon.svg'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::Full)
            ->font('Inter', provider: LocalFontProvider::class)
            ->monoFont('JetBrains Mono', provider: LocalFontProvider::class)
            ->colors([
                'primary' => Color::Zinc,
                'gray' => Color::Zinc,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function (): string {
                    $entity = app(EntityContextService::class)->activeEntity();
                    $code = EntityCode::tryFrom((string) ($entity?->code ?? ''));

                    if (! $code) {
                        return '';
                    }

                    $brand = $code->brandHex();
                    $brandAa = $code->brandAccessibleHex();
                    $brandSoft = $code->brandSoftHex();

                    return "<style>
                        :root {
                            --km-brand: {$brand};
                            --km-brand-aa: {$brandAa};
                            --km-brand-soft: {$brandSoft};
                        }
                        .fi-topbar {
                            border-top: 3px solid var(--km-brand);
                        }
                    </style>";
                },
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): string => view('filament.auth.auth-header', [
                    'showPortal' => true,
                ])->render(),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_REGISTER_FORM_BEFORE,
                fn (): string => view('filament.auth.auth-header', [
                    'showPortal' => false,
                ])->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_END,
                fn (): string => view('filament.auth.auth-footer')->render(),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                AutoLoginSuperAdmin::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
