@php
    $companies = [
        ['short' => 'STC', 'logo' => asset('images/entities/STC.png')],
        ['short' => 'Knoah Mari', 'logo' => asset('images/entities/knoah-mari.png')],
        ['short' => 'Red Goose', 'logo' => asset('images/entities/red-goose.png')],
        ['short' => 'PETC', 'logo' => asset('images/entities/PETC.png')],
    ];

    $features = [
        [
            'icon' => 'heroicon-o-qr-code',
            'title' => 'QR Attendance Scanning',
            'text' => 'Scan employee QR ID badges for time in and out, with late and undertime computed automatically.',
        ],
        [
            'icon' => 'heroicon-o-calendar-days',
            'title' => 'Leave Management',
            'text' => 'File, approve, and track leave credits for every employee across all companies.',
        ],
        [
            'icon' => 'heroicon-o-banknotes',
            'title' => 'Philippine Statutory Payroll',
            'text' => 'SSS and tax tables, 13th month pay, and payslips processed per company.',
        ],
        [
            'icon' => 'heroicon-o-shield-check',
            'title' => 'Role-Based Access',
            'text' => 'Company passkeys for HR Admin sign-up, with records scoped to each company.',
        ],
    ];
@endphp

<aside class="km-auth-brand" aria-label="Multi-Company HRIS">
    <div class="km-auth-brand-inner">
        <div class="km-auth-brand-head">
            <p class="km-auth-brand-title">Multi-Company HRIS</p>
            <p class="km-auth-brand-sub">Unified HR &amp; Payroll for all four companies</p>

            <div class="km-auth-logos">
                @foreach ($companies as $company)
                    <img src="{{ $company['logo'] }}" alt="{{ $company['short'] }}">
                @endforeach
            </div>
        </div>

        <div class="km-auth-brand-body">
            <h2 class="km-auth-brand-headline">One HR system across four companies</h2>
            <p class="km-auth-brand-copy">
                Employee records, QR attendance, leave approvals, and Philippine statutory payroll for every company, in one workspace.
            </p>

            <ul class="km-auth-features" aria-label="Platform capabilities">
                @foreach ($features as $feature)
                    <li class="km-auth-feature">
                        <span class="km-auth-feature-icon" aria-hidden="true">
                            <x-filament::icon :icon="$feature['icon']" class="km-auth-feature-svg" />
                        </span>
                        <div>
                            <p class="km-auth-feature-title">{{ $feature['title'] }}</p>
                            <p class="km-auth-feature-text">{{ $feature['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</aside>
