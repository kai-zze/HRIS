@php
    $isPortal = request()->is('portal*');
@endphp

<div
    wire:offline
    role="alert"
    aria-live="assertive"
    class="km-auth-network-alert"
>
    <x-filament::icon icon="heroicon-o-signal-slash" class="km-auth-tab-icon" />
    <span>You appear to be offline. Check your connection and try again.</span>
</div>

@if ($showTabs)
    <nav class="km-auth-tabs" aria-label="Account access">
        <a
            href="/admin/login"
            class="km-auth-tab {{ $active === 'login' ? 'is-active' : '' }}"
            @if ($active === 'login') aria-current="page" @endif
        >
            <x-filament::icon icon="heroicon-o-key" class="km-auth-tab-icon" aria-hidden="true" />
            <span>Sign in</span>
        </a>
        <a
            href="/admin/register"
            class="km-auth-tab {{ $active === 'register' ? 'is-active' : '' }}"
            @if ($active === 'register') aria-current="page" @endif
        >
            <x-filament::icon icon="heroicon-o-user-plus" class="km-auth-tab-icon" aria-hidden="true" />
            <span>Create account</span>
        </a>
    </nav>
@endif

@if ($showPortal)
    <div class="km-auth-portal">
        <p class="km-auth-portal-label" id="km-auth-portal-label">Select portal</p>
        <nav class="km-auth-portal-options" aria-labelledby="km-auth-portal-label">
            <a
                href="/admin/login"
                class="km-auth-portal-option {{ ! $isPortal ? 'is-active' : '' }}"
                @if (! $isPortal) aria-current="page" @endif
            >
                HR &amp; Admin
            </a>
            <a
                href="/portal/login"
                class="km-auth-portal-option {{ $isPortal ? 'is-active' : '' }}"
                @if ($isPortal) aria-current="page" @endif
            >
                Employee Portal
            </a>
        </nav>
        <p class="km-auth-portal-hint">HR staff use the HR &amp; Admin portal. Employees use the Employee Portal.</p>
    </div>
@endif
