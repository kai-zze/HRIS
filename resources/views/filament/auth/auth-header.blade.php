@php
    $isPortal = request()->is('portal*');
@endphp

<div class="km-auth-card-header">
    <img
        src="{{ asset('favicon.svg') }}"
        alt=""
        width="36"
        height="36"
        class="km-auth-mark"
        aria-hidden="true"
    >
    <h1 class="km-auth-title">Multi-Company HRIS</h1>
</div>

@if ($showPortal)
    <nav class="km-auth-portal" aria-label="Select portal">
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
@endif
