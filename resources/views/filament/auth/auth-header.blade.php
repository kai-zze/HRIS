@if (! empty($introHeading))
    <div class="km-auth-card-header">
        <h1 class="km-auth-intro-heading">{{ $introHeading }}</h1>
        @if (! empty($introSubheading))
            <p class="km-auth-intro-subheading">{{ $introSubheading }}</p>
        @endif
    </div>
@else
    <div class="km-auth-card-header">
        <h1 class="km-auth-title">Multi-Company HRIS</h1>
        @if (request()->is('admin/login', 'portal/login'))
            <p class="km-auth-subtitle">Sign in with your work email to open your workspace.</p>
        @endif
    </div>
@endif
