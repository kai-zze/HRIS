@php
    $isPortal = request()->is('portal*');
@endphp

<nav class="km-auth-switcher" aria-label="Select portal">
    <a
        href="/admin/login"
        class="km-auth-switcher-tab {{ ! $isPortal ? 'is-active' : '' }}"
        @if (! $isPortal) aria-current="page" @endif
    >
        HR &amp; Admin
    </a>
    <a
        href="/portal/login"
        class="km-auth-switcher-tab {{ $isPortal ? 'is-active' : '' }}"
        @if ($isPortal) aria-current="page" @endif
    >
        Employee Portal
    </a>
</nav>
