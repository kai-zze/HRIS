@php
    $isPortal = request()->is('portal*');
    $companies = [
        ['short' => 'STC', 'name' => 'Skill Tech Center', 'logo' => asset('images/entities/STC.png')],
        ['short' => 'Red Goose', 'name' => 'Red Goose', 'logo' => asset('images/entities/red-goose.png')],
        ['short' => 'PETC', 'name' => 'Emission Testing', 'logo' => asset('images/entities/PETC.png')],
        ['short' => 'Knoah Mari', 'name' => 'Knoah Mari', 'logo' => asset('images/entities/knoah-mari.png')],
    ];
@endphp

<aside class="km-auth-brand" aria-label="KM100 Corporate Group">
    <div class="km-auth-brand-inner">
        <div class="km-auth-brand-top">
            <div class="km-auth-logo-mark">
                <img src="{{ asset('images/km100-logo.png') }}" alt="KM100 Corporate Group">
            </div>
            <div class="km-auth-wordmark">
                <span class="km-auth-wordmark-title">KM100 HRIS</span>
                <span class="km-auth-wordmark-sub">Corporate Group Platform</span>
            </div>
        </div>

        <div class="km-auth-brand-body">
            <h2 class="km-auth-brand-headline">
                @if ($isPortal)
                    Your workday, timekeeping, and payslips in one place.
                @else
                    One workforce platform across all four KM100 companies.
                @endif
            </h2>
            <p class="km-auth-brand-copy">
                @if ($isPortal)
                    View your daily time records, file leave requests, download your QR ID badge, and access your payslips securely.
                @else
                    Manage employee records, QR attendance scanning, leave approvals, and Philippine statutory payroll from a single unified system.
                @endif
            </p>
        </div>

        <div class="km-auth-brand-footer">
            <div class="km-auth-entities" aria-label="Subsidiary Companies">
                @foreach ($companies as $company)
                    <div class="km-auth-entity-item" title="{{ $company['name'] }}">
                        <span class="km-auth-entity-logo">
                            <img src="{{ $company['logo'] }}" alt="{{ $company['short'] }}">
                        </span>
                        <span class="km-auth-entity-name">{{ $company['short'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="km-auth-meta">
                <span>&copy; {{ date('Y') }} KM100 Corporate Group</span>
                <span class="km-auth-meta-dot" aria-hidden="true"></span>
                <span>Role-Based Access</span>
            </div>
        </div>
    </div>
</aside>
