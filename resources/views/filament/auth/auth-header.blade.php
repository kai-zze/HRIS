@php
    $isPortal = request()->is('portal*');
@endphp

<div class="km-auth-card-header">
    <h1 class="km-auth-title">Multi-Company HRIS</h1>
</div>

@if (! empty($introHeading))
    <div class="km-auth-intro">
        <h2 class="km-auth-intro-heading">{{ $introHeading }}</h2>
        @if (! empty($introSubheading))
            <p class="km-auth-intro-subheading">{{ $introSubheading }}</p>
        @endif
    </div>
@endif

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
