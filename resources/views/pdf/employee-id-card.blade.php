<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $issuance->card_type->getLabel() }} - {{ $employee->employee_number }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 14mm;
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

        .sheet-table {
            margin: 6mm auto 0;
            border-collapse: separate;
            border-spacing: 8mm 0;
        }

        .sheet-cell {
            vertical-align: top;
        }

        .side-label {
            margin-bottom: 2mm;
            font-size: 7pt;
            font-weight: bold;
            letter-spacing: 0.4mm;
            text-transform: uppercase;
            color: #71717a;
            text-align: center;
        }

        .card {
            position: relative;
            width: 54mm;
            height: 85.6mm;
            overflow: hidden;
            background: #ffffff;
            border: 0.25mm dashed #cbd5e1;
            border-radius: 3mm;
        }

        .card-inner {
            padding: 3.2mm 2.2mm 2mm;
        }

        .front-header {
            width: 49.6mm;
            border-collapse: collapse;
        }

        .front-header td {
            vertical-align: middle;
        }

        .logo-cell {
            width: 8.5mm;
            padding-right: 1.2mm;
        }

        .logo-cell-wide {
            width: 16mm;
            padding-right: 2mm;
        }

        .logo {
            max-height: 7.5mm;
            max-width: 7.5mm;
        }

        .logo-wide {
            max-height: 5mm;
            max-width: 26mm;
        }

        .front-header-centered {
            width: 48mm;
            text-align: center;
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
            font-size: 4.3pt;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.15;
            letter-spacing: -0.04mm;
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
            margin-top: 1.4mm;
        }

        .photo-table {
            width: 20mm;
            margin: 0 auto;
            border-collapse: collapse;
        }

        .photo-frame {
            width: 20mm;
            height: 20mm;
            border: 0.25mm solid #e4e4e7;
            border-radius: 0;
            background: #f4f4f5;
            text-align: center;
            vertical-align: middle;
            overflow: hidden;
        }

        .photo {
            width: 20mm;
            height: 20mm;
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
            width: 17mm;
            margin: 1.4mm auto 0;
            border-collapse: collapse;
        }

        .qr-cell {
            width: 17mm;
            height: 17mm;
            padding: 0.3mm;
            border: 0.3mm solid #e4e4e7;
            border-radius: 0;
            background: #ffffff;
            text-align: center;
            vertical-align: middle;
        }

        .qr-code {
            width: 16.4mm;
            height: 16.4mm;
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

        .signature-block {
            position: absolute;
            bottom: 9.5mm;
            left: 3.2mm;
            width: 47.6mm;
        }

        .signature-table {
            width: 47.6mm;
            border-collapse: collapse;
        }

        .signature-table td {
            width: 22mm;
            height: 7mm;
            vertical-align: bottom;
            padding-bottom: 0.4mm;
            border-bottom: 0.25mm solid #a1a1aa;
            font-size: 3.8pt;
            color: #71717a;
            text-align: center;
        }

        .signature-img {
            max-height: 6.2mm;
            max-width: 20mm;
            display: block;
            margin: 0 auto;
        }

        .signature-table td.sig-gap {
            width: 3.6mm;
            border-bottom: none;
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
    <table class="sheet-table">
        <tr>
            <td class="sheet-cell">
                <div class="side-label">Front</div>
                <div class="card front">
        <div class="card-inner">
            @if ($isWideLogo && $logo && file_exists($logo))
                <div class="front-header-centered">
                    <img src="{{ $logo }}" class="logo-wide" alt="Logo">
                    @if ($entity?->address)
                        <div class="entity-address">{{ $entity->address }}</div>
                    @endif
                </div>
            @else
                <table class="front-header">
                    <tr>
                        <td class="logo-cell">
                            @if ($logo && file_exists($logo))
                                <img src="{{ $logo }}" class="logo" alt="Logo">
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
            @endif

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

            @php
                $cardName = $employee->card_display_name;
                $cardNameLength = mb_strlen($cardName);
                $cardNamePt = $cardNameLength > 34 ? '6pt' : ($cardNameLength > 24 ? '7pt' : '8.2pt');
            @endphp
            <div class="name" style="font-size: {{ $cardNamePt }};">{{ $cardName }}</div>
            <div class="id-label">{{ strtoupper($issuance->card_type->shortLabel()) }} ID</div>
            <div class="empno">{{ $employee->employee_number }}</div>
            <div class="role">
                {{ $roleLabel }}
            </div>

            <table class="qr-table">
                <tr>
                    <td class="qr-cell">
                        <img src="{{ $qrCode }}" class="qr-code" alt="Verification QR">
                    </td>
                </tr>
            </table>
            @if ($issuance->expires_at)
                <div class="valid">Valid until {{ $issuance->expires_at->format('M d, Y') }}</div>
            @endif
            </div>
        </div>
            </td>

            <td class="sheet-cell">
                <div class="side-label">Back</div>
                <div class="card back">
        <div class="card-inner">
            @if ($isWideLogo && $logo && file_exists($logo))
                <div class="front-header-centered">
                    <img src="{{ $logo }}" class="logo-wide" alt="Logo">
                    @if ($entity?->address)
                        <div class="entity-address">{{ $entity->address }}</div>
                    @endif
                </div>
            @else
                <table class="front-header">
                    <tr>
                        <td class="logo-cell">
                            @if ($logo && file_exists($logo))
                                <img src="{{ $logo }}" class="logo" alt="Logo">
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
            @endif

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
            @if ($issuance->expires_at)
                <tr>
                    <td class="label">Expires</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $issuance->expires_at->format('M d, Y') }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">Emergency Contact</td>
                <td class="colon">:</td>
                <td class="value">
                    @if ($emergencyContact)
                        {{ $emergencyContact->name }} ({{ $emergencyContact->relationship }})
                    @else
                        —
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label">Emergency No.</td>
                <td class="colon">:</td>
                <td class="value">
                    @if ($emergencyContact)
                        {{ $emergencyContact->contact_number }}
                        @if ($emergencyContact->alternate_contact)
                            <br>{{ $emergencyContact->alternate_contact }}
                        @endif
                    @else
                        —
                    @endif
                </td>
            </tr>
        </table>

        <div class="signature-block">
            <table class="signature-table">
                <tr>
                    <td>
                        @if (! empty($signature) && file_exists($signature))
                            <img src="{{ $signature }}" class="signature-img" alt="Employee Signature">
                        @endif
                    </td>
                    <td class="sig-gap"></td>
                    <td>
                        @if (! empty($hrSignature) && file_exists($hrSignature))
                            <img src="{{ $hrSignature }}" class="signature-img" alt="Authorized HR Signature">
                        @endif
                    </td>
                </tr>
            </table>
            <table style="width: 47.6mm; border-collapse: collapse;">
                <tr>
                    <td class="signature-label" style="width: 50%;">Employee signature</td>
                    <td class="signature-label" style="width: 50%;">Authorized HR</td>
                </tr>
            </table>
        </div>

        <div class="back-footer">
            This ID card is the property of {{ $entity?->name ?? 'Corporate Group' }}. If found, please return it to the HR office.
        </div>
        </div>
    </div>
            </td>
        </tr>
    </table>
</body>
</html>
