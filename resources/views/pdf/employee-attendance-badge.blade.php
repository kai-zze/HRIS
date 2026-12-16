<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Attendance Badge - {{ $employee->employee_number }}</title>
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

        .badge {
            width: 54mm;
            height: 85.6mm;
            overflow: hidden;
            background: #ffffff;
        }

        .header {
            width: 100%;
            border-collapse: collapse;
            background: #f4f4f5;
            border-bottom: 0.3mm solid #d4d4d8;
        }

        .header td {
            padding: 1.5mm 2mm;
            vertical-align: middle;
        }

        .logo {
            max-height: 7mm;
            max-width: 8mm;
        }

        .logo-fallback {
            width: 7mm;
            height: 7mm;
            background: #18181b;
            color: #ffffff;
            font-size: 6pt;
            font-weight: bold;
            text-align: center;
            line-height: 7mm;
        }

        .entity {
            font-size: 4.5pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: right;
            line-height: 1.1;
            letter-spacing: 0.05mm;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .content {
            padding: 2mm;
            text-align: center;
        }

        .photo-table {
            width: 16mm;
            margin: 0 auto;
            border-collapse: collapse;
        }

        .photo-cell {
            width: 16mm;
            height: 16mm;
            border: 0.4mm solid #e4e4e7;
            background: #f4f4f5;
            text-align: center;
            vertical-align: middle;
            font-size: 14pt;
            font-weight: bold;
            color: #52525b;
        }

        .photo-img {
            width: 16mm;
            height: 16mm;
        }

        .name {
            margin-top: 1.6mm;
            font-size: 8pt;
            font-weight: bold;
            line-height: 1.15;
        }

        .role {
            margin-top: 0.6mm;
            font-size: 4.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #71717a;
            letter-spacing: 0.15mm;
        }

        .dept {
            margin-top: 0.5mm;
            font-size: 5.8pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #3f3f46;
            letter-spacing: 0.1mm;
        }

        .qr-table {
            width: 24mm;
            margin: 2.6mm auto 0;
            border-collapse: collapse;
        }

        .qr-cell {
            width: 24mm;
            height: 24mm;
            border: 0.3mm solid #d4d4d8;
            padding: 0.8mm;
            background: #ffffff;
            text-align: center;
            vertical-align: middle;
        }

        .qr-img {
            width: 22mm;
            height: 22mm;
        }

        .empno {
            margin-top: 1.2mm;
            font-size: 5.6pt;
            font-weight: bold;
            letter-spacing: 0.45mm;
        }
    </style>
</head>
<body>
    <div class="badge">
        <table class="header">
            <tr>
                <td style="width: 9mm;">
                    @if ($logo && file_exists($logo))
                        <img src="{{ $logo }}" class="logo" alt="Logo">
                    @else
                        <div class="logo-fallback">{{ substr($employee->entity?->short_name ?? 'CO', 0, 2) }}</div>
                    @endif
                </td>
                <td>
                    <div class="entity">{{ $employee->entity?->name ?? 'Corporate Group' }}</div>
                </td>
            </tr>
        </table>

        <div class="content">
            <table class="photo-table">
                <tr>
                    <td class="photo-cell">
                        @if ($photo && file_exists($photo))
                            <img src="{{ $photo }}" class="photo-img" alt="Photo">
                        @else
                            {{ $initials ?: 'ID' }}
                        @endif
                    </td>
                </tr>
            </table>

            <div class="name">{{ $employee->card_display_name ?? trim("{$employee->first_name} {$employee->last_name}") }}</div>
            <div class="role">Employee ID</div>
            <div class="empno">{{ $employee->employee_number }}</div>
            <div class="dept">{{ $roleLabel }}</div>

            <table class="qr-table">
                <tr>
                    <td class="qr-cell">
                        <img src="{{ $qrCode }}" class="qr-img" alt="QR">
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
