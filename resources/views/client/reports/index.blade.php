{{-- Company users: reports for their vehicles, filterable by vehicle and date, with Excel / PDF export. --}}
@extends('layouts.app')

@section('title', 'Reports')

@php
    $descriptions = [
        'daily' => 'One line per vehicle per day: distance, driving and idle time, trips, top speed.',
        'monthly' => 'One line per vehicle per month (period up to 12 months).',
        'distance' => 'Total distance per vehicle for the period.',
        'overspeed' => 'Every time a vehicle drove faster than its speed limit.',
        'idle' => 'Every time a vehicle stood still with the engine running.',
        'trips' => 'Every trip with start, end, distance and duration.',
    ];
    $icons = ['daily' => 'calendar-days', 'monthly' => 'calendar-range', 'distance' => 'navigation', 'overspeed' => 'gauge', 'idle' => 'timer', 'trips' => 'route'];
    $selected = $query?->type ?? request('type', 'daily');
@endphp

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight">Reports</h1>
    <p class="mt-1 text-sm text-slate-500">Choose a report, a vehicle (or all vehicles) and a period. Dates are in {{ $tz }}. Export to Excel or PDF.</p>
</div>

<form method="GET" action="{{ route('client.reports.index') }}" class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" data-report-form
      x-data="{ type: @js($selected) }">
    <fieldset>
        <legend class="form-label">Report</legend>
        <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($types as $key => $label)
                <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-3 hover:border-brand-300 has-checked:border-brand-500 has-checked:bg-brand-50/60 has-checked:ring-2 has-checked:ring-brand-500/20">
                    <input type="radio" name="type" value="{{ $key }}" class="sr-only" x-model="type" @checked($selected === $key)>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><i data-lucide="{{ $icons[$key] }}" class="size-4.5"></i></span>
                    <span>
                        <span class="block text-sm font-semibold">{{ $label }}</span>
                        <span class="block text-xs text-slate-500">{{ $descriptions[$key] }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('type') <p class="form-error">{{ $message }}</p> @enderror
    </fieldset>

    <div class="mt-5 flex flex-wrap items-end gap-3">
        <div class="min-w-56 flex-1">
            <label for="vehicle" class="form-label">Vehicle</label>
            <select id="vehicle" name="vehicle" class="form-input">
                <option value="">All vehicles ({{ $vehicles->count() }})</option>
                @foreach ($vehicles as $v)
                    <option value="{{ $v->uid }}" @selected(request('vehicle') === $v->uid)>{{ $v->registration_no }}{{ $v->name ? ' · '.$v->name : '' }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="form-label">From</label>
            <input id="from" name="from" type="date" max="{{ $today }}" value="{{ $query?->from->toDateString() ?? request('from', $today) }}" class="form-input">
            @error('from') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="to" class="form-label">To</label>
            <input id="to" name="to" type="date" max="{{ $today }}" value="{{ $query?->to->toDateString() ?? request('to', $today) }}" class="form-input">
            @error('to') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="flex flex-wrap gap-1.5" aria-label="Quick periods">
            @foreach (['Today' => [0, 0], 'Yesterday' => [1, 1], 'Last 7 days' => [6, 0], 'Last 30 days' => [29, 0]] as $label => [$back, $end])
                <button type="button" class="rounded-lg border border-slate-200 px-2.5 py-2 text-xs font-medium text-slate-600 hover:border-brand-300 hover:text-brand-700"
                        data-quick-range data-from-back="{{ $back }}" data-to-back="{{ $end }}">{{ $label }}</button>
            @endforeach
        </div>
        <button type="submit" class="btn-primary"><i data-lucide="file-chart-column" class="size-4"></i> Show report</button>
    </div>
    <p class="form-hint mt-2" x-text="type === 'monthly' ? 'Monthly report: up to 12 months.' : 'Up to {{ config('trackpro.reports.max_days', 31) }} days.'"></p>
</form>

@if ($report)
    @php $export = $query->params(); @endphp
    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-report>
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-lg font-bold">{{ $report->title }}</h2>
                <p class="text-sm text-slate-500">{{ $meta['vehicles'] }} · {{ $meta['period'] }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('client.reports.export', ['format' => 'xlsx'] + $export) }}" class="btn-secondary" data-export="xlsx">
                    <i data-lucide="file-spreadsheet" class="size-4 text-green-700"></i> Excel
                </a>
                <a href="{{ route('client.reports.export', ['format' => 'pdf'] + $export) }}" class="btn-secondary" data-export="pdf">
                    <i data-lucide="file-text" class="size-4 text-red-600"></i> PDF
                </a>
            </div>
        </header>

        @if ($report->hasSimulated)
            <div class="flex items-start gap-2 border-b border-amber-200 bg-amber-50 px-5 py-2.5 text-sm text-amber-900" data-simulated-notice>
                <i data-lucide="flask-conical" class="mt-0.5 size-4 shrink-0"></i>
                <span>This report contains <strong>simulated demo GPS data</strong> (see the “Data” column). It is not real vehicle data.</span>
            </div>
        @endif
        @if ($report->truncated)
            <div class="border-b border-amber-200 bg-amber-50 px-5 py-2.5 text-sm text-amber-900">Only the first {{ number_format(\App\Reports\ReportService::MAX_ROWS) }} rows are shown. Choose a shorter period or one vehicle.</div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-sm">
                <thead>
                    <tr class="table-head">
                        @foreach ($report->columns as $i => $col)
                            <th class="{{ $i === 0 ? 'pl-5' : '' }} px-3 py-2.5 font-semibold whitespace-nowrap {{ \App\Reports\ReportFormatter::isNumeric($col) ? 'text-right' : '' }}">{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($report->rows as $row)
                        <tr class="hover:bg-slate-50/60">
                            @foreach ($report->columns as $i => $col)
                                @php $value = $row[$col['key']] ?? null; @endphp
                                <td class="{{ $i === 0 ? 'pl-5 font-medium' : '' }} px-3 py-2.5 whitespace-nowrap {{ \App\Reports\ReportFormatter::isNumeric($col) ? 'text-right tabular-nums' : '' }}">
                                    @if ($col['type'] === 'source')
                                        @if ($value === 'device')
                                            <span class="badge bg-green-50 text-green-700 ring-green-600/20">Live GPS</span>
                                        @elseif ($value === 'none')
                                            <span class="text-slate-400">No data</span>
                                        @else
                                            <span class="badge bg-amber-50 text-amber-800 ring-amber-600/25">{{ \App\Reports\ReportFormatter::sourceLabel($value) }}</span>
                                        @endif
                                    @elseif ($col['type'] === 'coords' && is_array($value))
                                        <a class="font-mono text-xs text-brand-600 hover:underline" target="_blank" rel="noopener"
                                           href="https://www.openstreetmap.org/?mlat={{ $value[0] }}&mlon={{ $value[1] }}#map=16/{{ $value[0] }}/{{ $value[1] }}">{{ $fmt->display($col, $value) }}</a>
                                    @elseif ($col['type'] === 'text' && $col['key'] === 'vehicle')
                                        <span class="plate-label">{{ $value }}</span>
                                    @else
                                        {{ $fmt->display($col, $value) }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($report->columns) }}" class="px-5 py-12 text-center text-slate-500">No data for this vehicle and period.</td></tr>
                    @endforelse
                </tbody>
                @if ($report->totals)
                    <tfoot>
                        <tr class="border-t-2 border-slate-200 bg-slate-50 font-semibold">
                            @foreach ($report->columns as $i => $col)
                                @php $value = $report->totals[$col['key']] ?? null; @endphp
                                <td class="{{ $i === 0 ? 'pl-5' : '' }} px-3 py-2.5 whitespace-nowrap {{ \App\Reports\ReportFormatter::isNumeric($col) ? 'text-right tabular-nums' : '' }}">
                                    {{ $value === null ? '' : (is_string($value) && ! is_numeric($value) ? $value : $fmt->display($col, $value)) }}
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        @foreach ($report->notes as $note)
            <p class="border-t border-slate-100 px-5 py-2.5 text-xs text-slate-500">{{ $note }}</p>
        @endforeach
    </section>
@else
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-500">Choose a report and press “Show report”.</div>
@endif

<script>
    // Quick period buttons fill in the From / To dates (in the company's time zone)
    document.querySelectorAll('[data-quick-range]').forEach((btn) => btn.addEventListener('click', () => {
        const today = new Date(@js($today) + 'T12:00:00Z');
        const day = (back) => new Date(today.getTime() - back * 86400000).toISOString().slice(0, 10);
        document.getElementById('from').value = day(Number(btn.dataset.fromBack));
        document.getElementById('to').value = day(Number(btn.dataset.toBack));
    }));
</script>
@endsection
