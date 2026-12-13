<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $issuance->card_type->getLabel() }} - {{ $employee->employee_number }}</title>
    <style>
        @page {
            size: 54mm 85.6mm;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            color: #18181b;
        }

        .card {
            position: relative;
            width: 54mm;
            height: 85.6mm;
            overflow: hidden;
            background: #ffffff;
        }

        .front {
            page-break-after: always;
        }

        .card-inner {
            padding: 2.4mm 3mm 2mm;
        }

        .front-header {
            width: 47.6mm;
            border-collapse: collapse;
        }

        .front-header td {
            vertical-align: middle;
        }

        .logo-cell {
            width: 10mm;
            padding-right: 2mm;
        }

        .logo-cell-wide {
            width: 16mm;
            padding-right: 2mm;
        }

        .logo {
            max-height: 9mm;
            max-width: 9mm;
        }

        .logo-wide {
            max-height: 7.5mm;
            max-width: 14.5mm;
        }

        .logo-fallback {
            width: 8.5mm;
            height: 8.5mm;
            border-radius: 50%;
            background: #18181b;
            color: #ffffff;
            font-size: 6pt;
            font-weight: bold;
            text-align: center;
            line-height: 8.5mm;
        }

        .entity-name {
            font-size: 5.5pt;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.15;
            color: #18181b;
        }

        .entity-address {
            margin-top: 0.5mm;
            font-size: 3.7pt;
            line-height: 1.2;
            color: #71717a;
        }

        .front-body {
            text-align: center;
            margin-top: 1.8mm;
        }

        .photo-table {
            width: 23.5mm;
            margin: 0 auto;
            border-collapse: collapse;
        }

        .photo-frame {
            width: 23.5mm;
            height: 23.5mm;
            border: 0.35mm solid #d4d4d8;
            border-radius: 1.8mm;
            background: #f4f4f5;
            text-align: center;
            vertical-align: middle;
            overflow: hidden;
        }

        .photo {
            width: 23.5mm;
            height: 23.5mm;
            object-fit: cover;
        }

        .photo-initials {
            font-size: 14pt;
            font-weight: bold;
            color: #52525b;
        }

        .name {
            margin-top: 1.6mm;
            font-size: 8.2pt;
            font-weight: bold;
            line-height: 1.12;
            color: #18181b;
        }

        .id-label {
            margin-top: 1mm;
            font-size: 4.2pt;
            font-weight: bold;
            letter-spacing: 0.2mm;
            text-transform: uppercase;
            color: #71717a;
        }

        .empno {
            margin-top: 0.3mm;
            font-size: 6.2pt;
            font-weight: bold;
            letter-spacing: 0.2mm;
            color: #18181b;
        }

        .role {
            margin-top: 0.6mm;
            font-size: 4.3pt;
            font-weight: bold;
            line-height: 1.15;
            text-transform: uppercase;
            color: #52525b;
        }

        .qr-table {
            width: 15.5mm;
            margin: 1.6mm auto 0;
            border-collapse: collapse;
        }

        .qr-cell {
            width: 15.5mm;
            height: 15.5mm;
            padding: 0.6mm;
            border: 0.3mm solid #e4e4e7;
            border-radius: 1mm;
            background: #ffffff;
            text-align: center;
            vertical-align: middle;
        }

        .qr-code {
            width: 14mm;
            height: 14mm;
        }

        .valid {
            margin-top: 0.7mm;
            font-size: 3.7pt;
            color: #71717a;
        }

        .back-section-title {
            margin-top: 2mm;
            padding-bottom: 0.8mm;
            border-bottom: 0.35mm solid #3f3f46;
            font-size: 6.2pt;
            font-weight: bold;
            letter-spacing: 0.15mm;
            text-transform: uppercase;
            color: #18181b;
        }

        .details {
            width: 48mm;
            margin-top: 1.2mm;
            border-collapse: collapse;
        }

        .details td {
            padding: 0.45mm 0;
            font-size: 4.3pt;
            line-height: 1.15;
            vertical-align: top;
        }

        .details .label {
            width: 17mm;
            color: #71717a;
        }

        .details .colon {
            width: 2mm;
            color: #71717a;
            text-align: center;
        }

        .details .value {
            color: #18181b;
            font-weight: bold;
        }

        .signature-table {
            width: 48mm;
            margin-top: 2.5mm;
            border-collapse: collapse;
        }

        .signature-table td {
            width: 24mm;
            padding-top: 3.5mm;
            border-bottom: 0.25mm solid #a1a1aa;
            font-size: 3.8pt;
            color: #71717a;
            text-align: center;
        }

        .signature-label {
            margin-top: 0.5mm;
            font-size: 3.8pt;
            color: #71717a;
            text-align: center;
        }

        .back-footer {
            position: absolute;
            bottom: 2.5mm;
            left: 3.2mm;
            width: 47.6mm;
            padding-top: 1.4mm;
            border-top: 0.3mm solid #d4d4d8;
            font-size: 3.8pt;
            line-height: 1.3;
            color: #71717a;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $isWideLogo = in_array($entity?->code, ['KNOAH', 'REDGOOSE'], true);
    @endphp
    <div class="card front">
        <div class="card-inner">
            <table class="front-header">
            <tr>
                <td class="{{ $isWideLogo ? 'logo-cell-wide' : 'logo-cell' }}">
                    @if ($logo && file_exists($logo))
                        <img src="{{ $logo }}" class="{{ $isWideLogo ? 'logo-wide' : 'logo' }}" alt="Logo">
                    @else
                        <div class="logo-fallback">{{ $theme['code'] ? substr($theme['code'], 0, 2) : 'CO' }}</div>
                    @endif
                </td>
                <td>
                    <div class="entity-name">{{ $entity?->name ?? 'Corporate Group' }}</div>
                    @if ($entity?->address)
                        <div class="entity-address">{{ $entity->address }}</div>
                    @endif
                </td>
            </tr>
        </table>

        <div class="front-body">
            <table class="photo-table">
                <tr>
                    <td class="photo-frame">
                        @if ($photo && file_exists($photo))
                            <img src="{{ $photo }}" class="photo" alt="Employee Photo">
                        @else
                            <span class="photo-initials">{{ $initials }}</span>
                        @endif
                    </td>
                </tr>
            </table>

            <div class="name">{{ $employee->full_name }}</div>
            <div class="id-label">{{ strtoupper($issuance->card_type->shortLabel()) }} ID</div>
            <div class="empno">{{ $employee->employee_number }}</div>
            <div class="role">
                {{ $roleLabel }}@if ($employee->department?->name) · {{ $employee->department->name }}@endif
            </div>

            <table class="qr-table">
                <tr>
                    <td class="qr-cell">
                        <img src="{{ $qrCode }}" class="qr-code" alt="Verification QR">
                    </td>
                </tr>
            </table>
            <div class="valid">{{ $issuance->serial_number }} · Valid until {{ $issuance->expires_at?->format('M d, Y') ?? 'No expiry' }}</div>
        </div>
        </div>
    </div>

    <div class="card back">
        <div class="card-inner">
            <table class="front-header">
            <tr>
                <td class="{{ $isWideLogo ? 'logo-cell-wide' : 'logo-cell' }}">
                    @if ($logo && file_exists($logo))
                        <img src="{{ $logo }}" class="{{ $isWideLogo ? 'logo-wide' : 'logo' }}" alt="Logo">
                    @else
                        <div class="logo-fallback">{{ $theme['code'] ? substr($theme['code'], 0, 2) : 'CO' }}</div>
                    @endif
                </td>
                <td>
                    <div class="entity-name">{{ $entity?->name ?? 'Corporate Group' }}</div>
                    @if ($entity?->address)
                        <div class="entity-address">{{ $entity->address }}</div>
                    @endif
                </td>
            </tr>
        </table>

        <div class="back-section-title">Employee Details</div>

        <table class="details">
            <tr>
                <td class="label">Date Hired</td>
                <td class="colon">:</td>
                <td class="value">{{ $employee->date_hired?->format('M d, Y') ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Employment</td>
                <td class="colon">:</td>
                <td class="value">{{ $employee->employment_status?->getLabel() ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Issued</td>
                <td class="colon">:</td>
                <td class="value">{{ $issuance->issued_at->format('M d, Y') }}</td>
            </tr>
            <tr>
                <td class="label">Expires</td>
                <td class="colon">:</td>
                <td class="value">{{ $issuance->expires_at?->format('M d, Y') ?? 'No expiry' }}</td>
            </tr>
            <tr>
                <td class="label">Serial No.</td>
                <td class="colon">:</td>
                <td class="value">{{ $issuance->serial_number }}</td>
            </tr>
            <tr>
                <td class="label">Emergency Contact</td>
                <td class="colon">:</td>
                <td class="value">
                    @if ($emergencyContact)
                        {{ $emergencyContact->name }} ({{ $emergencyContact->relationship }}) - {{ $emergencyContact->contact_number }}
                        @if ($emergencyContact->alternate_contact)
                            <br>Alt: {{ $emergencyContact->alternate_contact }}
                        @endif
                    @else
                        —
                    @endif
                </td>
            </tr>
            @if ($entity?->contact_number || $entity?->email)
                <tr>
                    <td class="label">HR Contact</td>
                    <td class="colon">:</td>
                    <td class="value">
                        {{ $entity->contact_number ?? '' }}@if ($entity->contact_number && $entity->email) · @endif{{ $entity->email ?? '' }}
                    </td>
                </tr>
            @endif
        </table>

        <table class="signature-table">
            <tr>
                <td></td>
                <td></td>
            </tr>
        </table>
        <table style="width: 47.6mm; border-collapse: collapse;">
            <tr>
                <td class="signature-label" style="width: 50%;">Employee signature</td>
                <td class="signature-label" style="width: 50%;">Authorized HR</td>
            </tr>
        </table>

        <div class="back-footer">
            This ID card is the property of {{ $entity?->name ?? 'Corporate Group' }}. If found, please return it to the HR office.
        </div>
        </div>
    </div>
</body>
</html>
