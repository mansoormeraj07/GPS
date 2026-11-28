{{--
    Report for PDF export (barryvdh/laravel-dompdf) – or, if that package is not installed,
    a printable web page ($printable = true): use the browser's Print → Save as PDF.
    Plain CSS only (dompdf does not understand Tailwind).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title }} – {{ $meta['company'] }}</title>
    <style>
        @page { margin: 18mm 12mm 16mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9.5px; color: #0f172a; margin: 0; }
        .head { border-bottom: 3px solid {{ $brandColor ?? '#1d63f0' }}; padding-bottom: 8px; margin-bottom: 10px; }
        .logo { max-height: 34px; max-width: 200px; margin-bottom: 4px; }
        .brand { font-size: 11px; font-weight: bold; color: {{ $brandColor ?? '#1d63f0' }}; letter-spacing: .04em; text-transform: uppercase; }
        h1 { font-size: 17px; margin: 2px 0 4px; }
        .info { color: #475569; line-height: 1.5; }
        .notice { background: #fffbeb; border: 1px solid #fcd34d; color: #78350f; padding: 6px 8px; margin: 8px 0; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th { background: #0a1a3f; color: #fff; text-align: left; padding: 5px 6px; font-size: 9px; }
        td { padding: 4px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        tfoot td { font-weight: bold; background: #eef2f7 !important; border-top: 2px solid #94a3b8; }
        .num { text-align: right; white-space: nowrap; }
        .sim { color: #92400e; font-weight: bold; }
        .live { color: #15803d; font-weight: bold; }
        .empty { text-align: center; color: #64748b; padding: 20px; }
        .note { color: #64748b; margin-top: 6px; }
        .foot { position: fixed; bottom: -10mm; left: 0; right: 0; color: #94a3b8; font-size: 8px; }
        .print-bar { font-family: Arial, sans-serif; background: #0a1a3f; color: #fff; padding: 10px 16px; display: flex; gap: 12px; align-items: center; font-size: 13px; }
        .print-bar button { background: #2f7bff; color: #fff; border: 0; border-radius: 6px; padding: 7px 14px; font-weight: bold; cursor: pointer; }
        @media print { .print-bar { display: none; } }
        @if ($printable) .page { padding: 16px; font-size: 11px; } @endif
    </style>
</head>
<body>
    @if ($printable)
        <div class="print-bar">
            <button type="button" onclick="window.print()">Print / Save as PDF</button>
            <span>The PDF package is not installed on the server, so this printable page is shown instead (see README-PHASE6).</span>
        </div>
    @endif

    <div class="page">
        <div class="head">
            @if (! empty($brandLogo))
                <img class="logo" src="{{ $brandLogo }}" alt="">
            @endif
            <div class="brand">{{ $brandName ?? config('trackpro.name', 'TrackPro GPS') }}</div>
            <h1>{{ $report->title }}</h1>
            <div class="info">
                @foreach ($info as $line)
                    @unless (str_starts_with($line, 'NOTICE:'))
                        {{ $line }}<br>
                    @endunless
                @endforeach
            </div>
        </div>

        @if ($report->hasSimulated)
            <div class="notice">SIMULATED DATA: this report contains demo GPS data from simulated devices. It is not real vehicle data.</div>
        @endif

        <table>
            <thead>
                <tr>
                    @foreach ($report->columns as $col)
                        <th class="{{ \App\Reports\ReportFormatter::isNumeric($col) ? 'num' : '' }}">{{ $col['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($report->rows as $row)
                    <tr>
                        @foreach ($report->columns as $col)
                            @php $value = $row[$col['key']] ?? null; @endphp
                            @if ($col['type'] === 'source')
                                <td class="{{ $value === 'device' ? 'live' : 'sim' }}">{{ \App\Reports\ReportFormatter::sourceLabel($value) }}</td>
                            @else
                                <td class="{{ \App\Reports\ReportFormatter::isNumeric($col) ? 'num' : '' }}">{{ $fmt->display($col, $value) }}</td>
                            @endif
                        @endforeach
                    </tr>
                @empty
                    <tr><td class="empty" colspan="{{ count($report->columns) }}">No data for this vehicle and period.</td></tr>
                @endforelse
            </tbody>
            @if ($report->totals)
                <tfoot>
                    <tr>
                        @foreach ($report->columns as $col)
                            @php $value = $report->totals[$col['key']] ?? null; @endphp
                            <td class="{{ \App\Reports\ReportFormatter::isNumeric($col) ? 'num' : '' }}">{{ $value === null ? '' : (is_string($value) && ! is_numeric($value) ? $value : $fmt->display($col, $value)) }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>

        @foreach ($report->notes as $note)
            <div class="note">{{ $note }}</div>
        @endforeach
        @if ($report->truncated)
            <div class="note">Only the first {{ \App\Reports\ReportService::MAX_ROWS }} rows are included.</div>
        @endif
    </div>

    @unless ($printable)
        <div class="foot">{{ $meta['company'] }} · {{ $report->title }} · generated {{ $meta['generated'] }} · {{ $brandName ?? config('trackpro.name') }}</div>
    @endunless
</body>
</html>
