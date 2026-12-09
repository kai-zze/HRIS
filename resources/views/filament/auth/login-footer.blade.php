@if (request()->is('portal*'))
    <p class="km-auth-footer-note">Need your account credentials? Contact your branch HR Administrator.</p>
@endif

@include('filament.auth.scripts')
