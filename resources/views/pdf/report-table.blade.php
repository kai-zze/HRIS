<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 14mm 10mm 16mm 10mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: {{ count($headers) > 16 ? '7px' : '8.5px' }};
            color: #0f172a;
            margin: 0;
        }
        .header {
            border-bottom: 2px solid #1e293b;
            padding-bottom: 8px;
            margin-bottom: 10px;
            display: table;
            width: 100%;
        }
        .header-left {
            display: table-cell;
            vertical-align: middle;
        }
        .header-right {
            display: table-cell;
            vertical-align: middle;
            text-align: right;
        }
        .title {
            font-size: 14px;
            font-weight: bold;
            margin: 0;
            color: #0f172a;
        }
        .meta {
            font-size: 8.5px;
            color: #475569;
            margin-top: 3px;
        }
        .badge {
            display: inline-block;
            background-color: #f1f5f9;
            color: #1e293b;
            border: 1px solid #cbd5e1;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }
        th {
            background-color: #1e293b;
            color: #ffffff;
            text-align: left;
            padding: {{ count($headers) > 16 ? '4px 3px' : '5px 6px' }};
            font-size: {{ count($headers) > 16 ? '6.5px' : '7.8px' }};
            border: 1px solid #1e293b;
            font-weight: bold;
        }
        td {
            padding: {{ count($headers) > 16 ? '3px 3px' : '4px 6px' }};
            border: 1px solid #e2e8f0;
            font-size: {{ count($headers) > 16 ? '6.5px' : '7.8px' }};
            word-wrap: break-word;
            vertical-align: top;
        }
        td.num, th.num {
            text-align: right;
        }
        tbody tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .empty {
            text-align: center;
            padding: 18px;
            color: #71717a;
            font-size: 9px;
        }
        .footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            height: 8mm;
            border-top: 1px solid #e4e4e7;
            padding-top: 3px;
            font-size: 7.5px;
            color: #71717a;
        }
        .footer-right {
            float: right;
        }
    </style>
</head>
<body>
    <div class="footer">
        <span>Multi-Company HRIS - Confidential Compliance Export</span>
        <span class="footer-right">Generated {{ now()->format('F d, Y h:i A') }}</span>
    </div>

    <div class="header">
        <div class="header-left">
            <div class="title">{{ $title }}</div>
            <div class="meta">{{ $subtitle }}</div>
        </div>
        <div class="header-right">
            <span class="badge">{{ count($rows) }} {{ count($rows) === 1 ? 'Record' : 'Records' }}</span>
        </div>
    </div>

    @php
        $numericCols = [];
        if (count($rows) > 0) {
            foreach ($rows[0] as $idx => $val) {
                $numericCols[$idx] = is_numeric($val);
            }
        }
    @endphp

    <table>
        <thead>
            <tr>
                @foreach($headers as $idx => $header)
                    <th class="{{ ($numericCols[$idx] ?? false) ? 'num' : '' }}">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $idx => $cell)
                        <td class="{{ ($numericCols[$idx] ?? false) ? 'num' : '' }}">{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" class="empty">No records found for the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
