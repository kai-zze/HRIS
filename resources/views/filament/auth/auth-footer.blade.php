@php
    try {
        $memberEntities = \App\Models\Entity::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'code', 'name', 'short_name', 'logo_path']);
    } catch (\Throwable) {
        $memberEntities = collect();
    }
@endphp

@if (request()->routeIs('filament.admin.auth.login'))
    <p class="km-auth-switch">
        New to Multi-Company HRIS?
        <a href="/admin/register">Create an account</a>
    </p>
@elseif (request()->routeIs('filament.admin.auth.register'))
    <p class="km-auth-switch">
        Already have an account?
        <a href="/admin/login">Sign in</a>
    </p>
@elseif (request()->is('portal/login'))
    <p class="km-auth-switch">
        Need your account credentials? Contact your branch HR Administrator.
    </p>
@elseif (request()->routeIs('filament.admin.auth.password-reset.*', 'filament.portal.auth.password-reset.*'))
    <p class="km-auth-switch">
        Remembered your password?
        <a href="{{ request()->is('portal*') ? '/portal/login' : '/admin/login' }}">Back to sign in</a>
    </p>
@endif

@if ($memberEntities->isNotEmpty())
    <div class="km-auth-companies" aria-label="Member companies">
        <p class="km-auth-companies-label">Member Companies</p>
        <div class="km-auth-companies-row">
            @foreach ($memberEntities as $entity)
                @php
                    $logoUrl = $entity->logo_url;
                    $label = $entity->short_name ?: $entity->name;
                    $isWideLogo = in_array($entity->code, ['KNOAH', 'REDGOOSE'], true);
                @endphp
                <div class="km-auth-company-item" title="{{ $entity->name }}">
                    @if ($logoUrl)
                        <img
                            src="{{ $logoUrl }}"
                            alt="{{ $entity->name }}"
                            class="km-auth-company-logo {{ $isWideLogo ? 'is-wide' : 'is-seal' }}"
                            loading="lazy"
                        >
                        @unless ($isWideLogo)
                            <span class="km-auth-company-name">{{ $label }}</span>
                        @endunless
                    @else
                        <span class="km-auth-company-name">{{ $label }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif

@include('filament.auth.scripts')
