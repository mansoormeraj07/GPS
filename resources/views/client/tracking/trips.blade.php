{{-- Company users: trips of one vehicle for a day (or up to 7 days). Times in the company's time zone. --}}
@extends('layouts.app')

@section('title', 'Trip history')

@php
    $fmtDuration = function (int $s) { $h = intdiv($s, 3600); $m = intdiv($s % 3600, 60); return $h ? "{$h} h {$m} min" : "{$m} min"; };
    $local = fn (int $ts) => \Illuminate\Support\Carbon::createFromTimestamp($ts, $tz);
@endphp

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight">Trip history</h1>
    <p class="mt-1 text-sm text-slate-500">A trip starts when the vehicle moves and ends when it stands still for {{ config('trackpro.tracking.stop_minutes') }} minutes or the ignition is switched off. Times are in {{ $tz }}.</p>
</div>

<form method="GET" class="mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
    <div class="min-w-56 flex-1">
        <label for="vehicle" class="form-label">Vehicle</label>
        <select id="vehicle" name="vehicle" class="form-input" required>
            <option value="">Choose a vehicle…</option>
            @foreach ($vehicles as $v)
                <option value="{{ $v->uid }}" @selected($vehicle?->id === $v->id)>{{ $v->registration_no }}{{ $v->name ? ' · '.$v->name : '' }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="from" class="form-label">From</label>
        <input id="from" name="from" type="date" value="{{ $from->toDateString() }}" class="form-input">
    </div>
    <div>
        <label for="to" class="form-label">To</label>
        <input id="to" name="to" type="date" value="{{ $to->toDateString() }}" class="form-input">
        @error('to') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <button type="submit" class="btn-primary"><i data-lucide="search" class="size-4"></i> Show trips</button>
</form>

@if ($vehicle)
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @include('partials.stat-card', ['label' => 'Trips', 'value' => $totals['count'], 'icon' => 'route', 'accent' => true, 'note' => e($vehicle->registration_no)])
        @include('partials.stat-card', ['label' => 'Distance', 'value' => number_format($totals['distance_km'], 1), 'unit' => 'km', 'icon' => 'navigation', 'tone' => 'blue'])
        @include('partials.stat-card', ['label' => 'Driving time', 'value' => $fmtDuration($totals['duration_s']), 'icon' => 'timer', 'tone' => 'green'])
        @include('partials.stat-card', ['label' => 'Top speed', 'value' => $totals['max_speed_kmh'], 'unit' => 'km/h', 'icon' => 'gauge', 'tone' => 'amber'])
    </div>

    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-sm">
                <thead>
                    <tr class="table-head">
                        <th class="px-5 py-2.5 font-semibold">Start</th>
                        <th class="px-3 py-2.5 font-semibold">End</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Distance</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Duration</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Idle</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Max / avg speed</th>
                        <th class="px-3 py-2.5 font-semibold">Data</th>
                        <th class="px-5 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($trips as $trip)
                        @php
                            $start = $local($trip['start_t']);
                            $end = $local($trip['end_t']);
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <div class="font-semibold">{{ $start->format('d M, H:i') }}</div>
                                <div class="font-mono text-[11px] text-slate-500">{{ number_format($trip['start_lat'], 5) }}, {{ number_format($trip['start_lng'], 5) }}</div>
                            </td>
                            <td class="px-3 py-3">
                                <div class="font-semibold">{{ $trip['in_progress'] ? 'In progress' : $end->format('H:i') }}</div>
                                <div class="font-mono text-[11px] text-slate-500">{{ number_format($trip['end_lat'], 5) }}, {{ number_format($trip['end_lng'], 5) }}</div>
                            </td>
                            <td class="px-3 py-3 text-right font-semibold tabular-nums">{{ number_format($trip['distance_km'], 1) }} km</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $fmtDuration($trip['duration_s']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-slate-500">{{ $fmtDuration($trip['idle_s']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $trip['max_speed_kmh'] }} / {{ $trip['avg_speed_kmh'] }} km/h</td>
                            <td class="px-3 py-3">
                                @if ($trip['source'] === 'device')
                                    <span class="badge bg-green-50 text-green-700 ring-green-600/20">Live GPS</span>
                                @elseif ($trip['source'] === 'simulated')
                                    <span class="badge bg-amber-50 text-amber-800 ring-amber-600/25">Simulated</span>
                                @else
                                    <span class="badge bg-amber-50 text-amber-800 ring-amber-600/25">Partly simulated</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a class="btn-secondary btn-sm"
                                   href="{{ route('client.playback', ['vehicle' => $vehicle->uid, 'from' => $start->copy()->subMinute()->format('Y-m-d\TH:i'), 'to' => $end->copy()->addMinutes(2)->format('Y-m-d\TH:i')]) }}">
                                    <i data-lucide="circle-play" class="size-3.5"></i> Play
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center text-slate-500">No trips for {{ $vehicle->registration_no }} in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@else
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-500">Choose a vehicle and a date to see its trips.</div>
@endif
@endsection
