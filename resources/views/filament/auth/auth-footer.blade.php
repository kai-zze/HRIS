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
@endif

@include('filament.auth.scripts')
