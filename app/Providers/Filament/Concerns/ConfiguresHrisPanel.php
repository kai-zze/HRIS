<?php

namespace App\Providers\Filament\Concerns;

use App\Enums\EntityCode;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\AutoLoginSuperAdmin;
use App\Services\EntityContextService;
use Filament\Enums\ThemeMode;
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
use Illuminate\Foundation\Vite as ViteFactory;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;

trait ConfiguresHrisPanel
{
    protected function configureHrisPanel(Panel $panel): Panel
    {
        return $panel
            ->spa(hasPrefetching: true)
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index')
            ->unsavedChangesAlerts()
            ->brandName('')
            ->brandLogo(fn () => view('filament.admin.components.brand-logo'))
            ->brandLogoHeight('5.25rem')
            ->favicon('/favicon.svg')
            ->darkMode(true)
            ->defaultThemeMode(ThemeMode::Light)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::Full)
            ->font('Inter', provider: LocalFontProvider::class)
            ->monoFont('Chivo Mono', provider: LocalFontProvider::class)
            ->colors([
                'primary' => Color::Zinc,
                'gray' => Color::Zinc,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn (): string => '<meta name="color-scheme" content="light">'
                    .'<link rel="icon" type="image/svg+xml" href="/favicon.svg">'
                    ."<script>(function(){try{var t=localStorage.getItem('theme');var m=document.querySelector('meta[name=\"color-scheme\"]');if(m&&(t==='light'||t==='dark')){m.content=t;}}catch(e){}})();</script>"
                    .Vite::fonts(['inter', 'chivo-mono'])->toHtml(),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function (): string {
                    $entity = app(EntityContextService::class)->activeEntity();
                    $code = EntityCode::tryFrom((string) ($entity?->code ?? ''));

                    // Group scope ("All Operating Businesses") stays neutral slate —
                    // never borrow a single company's brand color.
                    // Identity keeps the raw logo color; interactive accents use a
                    // safe shade (deep maroon for Red Goose) so actions never look like alerts.
                    $brand = $code ? $code->uiAccentHex() : '#475569';
                    $brandAa = $code ? $code->uiAccentAccessibleHex() : '#334155';
                    $brandSoft = $code ? $code->uiAccentSoftHex() : '#F1F5F9';
                    $brandIdentity = $code ? $code->identityHex() : '#475569';

                    return "<style>
                        :root {
                            --km-brand: {$brand};
                            --km-brand-aa: {$brandAa};
                            --km-brand-soft: {$brandSoft};
                            --km-brand-identity: {$brandIdentity};
                        }
                        .dark {
                            --km-brand-soft: color-mix(in oklab, {$brandIdentity} 16%, var(--km-surface));
                        }
                    </style>".app(ViteFactory::class)('resources/js/app.js');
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
                PanelsRenderHook::AUTH_PASSWORD_RESET_REQUEST_FORM_BEFORE,
                fn (): string => view('filament.auth.auth-header', [
                    'showPortal' => false,
                    'introHeading' => 'Forgot your password?',
                    'introSubheading' => "Enter your work email and we'll send you a reset link.",
                ])->render(),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_PASSWORD_RESET_RESET_FORM_BEFORE,
                fn (): string => view('filament.auth.auth-header', [
                    'showPortal' => false,
                    'introHeading' => 'Set a new password',
                    'introSubheading' => 'Choose a strong password for your account.',
                ])->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_END,
                fn (): string => view('filament.auth.auth-footer')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.components.document-lightbox')->render(),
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
