<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>ID Verification{{ $issuance?->employee?->entity?->short_name ? ' — '.$issuance->employee->entity->short_name : '' }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            background: #f4f4f5;
            color: #18181b;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: max(16px, env(safe-area-inset-top, 0px)) max(12px, env(safe-area-inset-right, 0px)) max(20px, env(safe-area-inset-bottom, 0px)) max(12px, env(safe-area-inset-left, 0px));
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }

        .shell {
            width: 100%;
            max-width: 440px;
            margin: auto;
            background: #ffffff;
            border: 1px solid #e4e4e7;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 18px 40px rgba(24, 24, 27, 0.08);
        }

        .brandbar {
            padding: 14px 16px;
            color: #18181b;
            background: #ffffff;
            border-bottom: 1px solid #e4e4e7;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px 12px;
        }

        .brand-logo-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            flex: 1 1 auto;
        }

        .brand-logo-wrap > div {
            min-width: 0;
        }

        .brand-logo-wide {
            height: auto;
            max-height: 28px;
            max-width: min(150px, 56vw);
            width: auto;
            object-fit: contain;
            display: block;
        }

        .brand-logo-seal {
            width: 36px;
            height: 36px;
            object-fit: contain;
            flex: 0 0 auto;
        }

        .brand-name {
            font-size: 13px;
            font-weight: 800;
            line-height: 1.2;
            color: #18181b;
            text-transform: uppercase;
            overflow-wrap: anywhere;
        }

        .brand-address {
            margin-top: 2px;
            font-size: 10px;
            color: #71717a;
            line-height: 1.3;
            overflow-wrap: anywhere;
        }

        .brand-sub {
            font-size: 10px;
            font-weight: 700;
            color: #71717a;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            flex: 0 0 auto;
        }

        .content {
            padding: 20px 16px;
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .status-valid {
            background: #dcfce7;
            color: #166534;
        }

        .status-invalid {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: currentColor;
        }

        .identity {
            display: flex;
            gap: 14px;
            align-items: center;
            margin-top: 20px;
        }

        .identity > :last-child {
            min-width: 0;
        }

        .photo,
        .photo-fallback {
            width: 96px;
            height: 96px;
            aspect-ratio: 1 / 1;
            border-radius: 0;
            border: none;
            background: #f4f4f5;
            object-fit: cover;
            flex: 0 0 auto;
        }

        .photo-fallback {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            font-weight: 800;
            color: #71717a;
        }

        .name {
            font-size: clamp(18px, 5.5vw, 22px);
            font-weight: 800;
            line-height: 1.15;
            overflow-wrap: anywhere;
        }

        .role {
            margin-top: 5px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: {{ $theme['accent_accessible'] ?? '#c2620a' }};
        }

        .dept {
            margin-top: 3px;
            font-size: 12px;
            color: #71717a;
        }

        .meta {
            margin-top: 18px;
            border: 1px solid #e4e4e7;
            border-radius: 14px;
            overflow: hidden;
        }

        .meta-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: baseline;
            gap: 2px 12px;
            padding: 10px 13px;
            border-bottom: 1px solid #f4f4f5;
            font-size: 12px;
        }

        .meta-row:last-child {
            border-bottom: 0;
        }

        .meta-label {
            color: #71717a;
            flex: 0 0 auto;
        }

        .meta-value {
            font-weight: 700;
            text-align: right;
            word-break: break-word;
            overflow-wrap: anywhere;
            margin-left: auto;
        }

        .note {
            margin-top: 18px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid #e4e4e7;
            background: #f8fafc;
            font-size: 12px;
            line-height: 1.5;
            color: #52525b;
        }

        .invalid-body {
            padding: 26px 22px 30px;
            text-align: center;
        }

        .invalid-icon {
            width: 54px;
            height: 54px;
            margin: 0 auto 14px;
            border-radius: 999px;
            background: #fee2e2;
            color: #b91c1c;
            font-size: 28px;
            font-weight: 800;
            line-height: 54px;
        }

        .invalid-title {
            font-size: 20px;
            font-weight: 800;
        }

        .invalid-text {
            margin-top: 8px;
            font-size: 13px;
            line-height: 1.55;
            color: #71717a;
        }

        .privacy {
            margin: 0;
            padding: 14px 22px 18px;
            border-top: 1px solid #f4f4f5;
            font-size: 10px;
            line-height: 1.5;
            color: #52525b;
            text-align: center;
        }

        @media (max-width: 420px) {
            .identity {
                align-items: flex-start;
                gap: 12px;
            }

            .photo,
            .photo-fallback {
                width: 76px;
                height: 76px;
            }

            .content {
                padding: 18px 14px;
            }

            .invalid-body {
                padding: 22px 16px 26px;
            }

            .brand-sub {
                font-size: 9px;
            }
        }

        @media (max-width: 340px) {
            .photo,
            .photo-fallback {
                width: 64px;
                height: 64px;
            }

            .brandbar {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    @php
        $entity = $issuance?->employee?->entity;
        $isWideLogo = in_array($entity?->code, ['KNOAH', 'REDGOOSE'], true);
    @endphp
    <main class="shell">
        <div class="brandbar">
            <div class="brand-logo-wrap">
                @if ($isWideLogo && $entity?->logo_url)
                    <div>
                        <img src="{{ $entity->logo_url }}" alt="{{ $entity->name }}" class="brand-logo-wide">
                        @if ($entity?->address)
                            <div class="brand-address">{{ $entity->address }}</div>
                        @endif
                    </div>
                @elseif ($entity?->logo_url)
                    <img src="{{ $entity->logo_url }}" alt="{{ $entity->name }}" class="brand-logo-seal">
                    <div>
                        <div class="brand-name">{{ $entity->name }}</div>
                        @if ($entity?->address)
                            <div class="brand-address">{{ $entity->address }}</div>
                        @endif
                    </div>
                @else
                    <div>
                        <div class="brand-name">{{ $entity?->name ?? 'KM100 Group' }}</div>
                    </div>
                @endif
            </div>
            <div class="brand-sub">ID Verification</div>
        </div>

        @if (! $issuance)
            <div class="invalid-body">
                <div class="invalid-icon">!</div>
                <div class="invalid-title">ID Not Found</div>
                <p class="invalid-text">
                    This verification code does not match any issued employee or HR identification card.
                    Please ask the card holder to present a current HR-issued ID.
                </p>
            </div>
        @elseif ($issuance->isActive() && $issuance->employee)
            <div class="content">
                <span class="status status-valid"><span class="dot"></span>Verified Active ID</span>

                <div class="identity">
                    @if ($photo)
                        <img src="{{ $photo }}" class="photo" alt="Employee photo">
                    @else
                        <div class="photo-fallback">
                            {{ strtoupper(substr((string) $issuance->employee->first_name, 0, 1).substr((string) $issuance->employee->last_name, 0, 1)) ?: 'ID' }}
                        </div>
                    @endif

                    <div>
                        <div class="name">{{ $issuance->employee->full_name }}</div>
                        <div class="role">{{ $issuance->employee->position?->title ?? 'Employee' }}</div>
                        @if ($issuance->employee->department?->name)
                            <div class="dept">{{ $issuance->employee->department->name }}</div>
                        @endif
                    </div>
                </div>

                <div class="meta">
                    <div class="meta-row">
                        <span class="meta-label">ID Type</span>
                        <span class="meta-value">{{ $issuance->card_type->getLabel() }}</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Employee No.</span>
                        <span class="meta-value">{{ $issuance->employee->employee_number }}</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Entity</span>
                        <span class="meta-value">{{ $issuance->employee->entity?->name ?? '—' }}</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Issued</span>
                        <span class="meta-value">{{ $issuance->issued_at->format('M d, Y') }}</span>
                    </div>
                    @if ($issuance->expires_at)
                        <div class="meta-row">
                            <span class="meta-label">Valid Until</span>
                            <span class="meta-value">{{ $issuance->expires_at->format('M d, Y') }}</span>
                        </div>
                    @endif
                    <div class="meta-row">
                        <span class="meta-label">Serial</span>
                        <span class="meta-value">{{ $issuance->serial_number }}</span>
                    </div>
                </div>

                <div class="note">
                    This page confirms that the presented ID is active and was issued by the company.
                    It does not display personal contact details.
                </div>
            </div>
        @else
            <div class="invalid-body">
                @if ($issuance->isExpired() || $issuance->status === \App\Enums\IdIssuanceStatus::Expired)
                    <span class="status status-warning"><span class="dot"></span>Expired ID</span>
                    <div class="invalid-title" style="margin-top: 16px;">This ID Has Expired</div>
                @else
                    <div class="invalid-icon">!</div>
                    <span class="status status-invalid"><span class="dot"></span>Not Valid</span>
                    <div class="invalid-title" style="margin-top: 16px;">This ID Is No Longer Active</div>
                @endif

                <p class="invalid-text">
                    The scanned card has a status of <strong>{{ $issuance->isExpired() ? 'Expired' : $issuance->status->getLabel() }}</strong>.
                    It may have been replaced, revoked, lost, or expired. Please contact the issuing HR office
                    for a replacement or further verification.
                </p>

                <div class="meta" style="text-align: left;">
                    <div class="meta-row">
                        <span class="meta-label">ID Type</span>
                        <span class="meta-value">{{ $issuance->card_type->getLabel() }}</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Entity</span>
                        <span class="meta-value">{{ $issuance->employee?->entity?->name ?? '—' }}</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Serial</span>
                        <span class="meta-value">{{ $issuance->serial_number }}</span>
                    </div>
                </div>
            </div>
        @endif

        <p class="privacy">
            Privacy notice: this verification page displays only identity and ID validity information.
            Emergency contacts and personal contact details are never shown publicly.
        </p>
    </main>
</body>
</html>
