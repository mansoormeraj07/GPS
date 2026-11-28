{{-- B. CLIENT DASHBOARD – one company's fleet only. Real data: App\Dashboard\DashboardData. --}}
@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $pct = fn ($part, $whole) => $whole ? round($part / $whole * 100) : 0;
    $statusMeta = [
        'moving' => ['Moving', 'bg-green-50 text-green-700 ring-green-600/20', 'bg-moving'],
        'idle' => ['Idle', 'bg-amber-50 text-amber-800 ring-amber-600/25', 'bg-idle'],
        'offline' => ['Offline', 'bg-slate-100 text-slate-600 ring-slate-500/20', 'bg-offline'],
    ];
    $severity = [
        'critical' => ['Critical', 'bg-red-50 text-red-600', 'text-red-700'],
        'warning' => ['Warning', 'bg-amber-50 text-amber-700', 'text-amber-700'],
        'info' => ['Info', 'bg-brand-50 text-brand-600', 'text-slate-500'],
    ];
    $distanceChange = $stats['distance_yesterday'] ? ($stats['distance_today'] - $stats['distance_yesterday']) / $stats['distance_yesterday'] * 100 : 0;

    // Only what the map needs, as plain values for JavaScript
    $mapVehicles = array_values(array_map(fn ($v) => [
        'id' => $v['id'], 'registration' => $v['registration'], 'model' => $v['model'], 'driver' => $v['driver'],
        'status' => $v['status'], 'speed' => $v['speed'], 'heading' => $v['heading'], 'ignition' => $v['ignition'],
        'lat' => (float) $v['lat'], 'lng' => (float) $v['lng'], 'source' => $v['source'],
        'last_update_human' => $v['last_update'] ? $v['last_update']->diffForHumans() : 'never',
    ], array_filter($vehicles, fn ($v) => $v['lat'] !== null && $v['lng'] !== null)));

    $order = ['moving' => 0, 'idle' => 1, 'offline' => 2];
    $tableRows = $vehicles;
    usort($tableRows, fn ($a, $b) => [$order[$a['status']], -$a['speed']] <=> [$order[$b['status']], -$b['speed']]);
    $tableRows = array_slice($tableRows, 0, 8);
@endphp

{{-- Page heading --}}
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">{{ $company['name'] }} · {{ $company['role'] }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ explode(' ', $company['user'])[0] }}</h1>
        <p class="mt-1 text-sm text-slate-500">Here is your fleet right now</p>
    </div>
    <div class="flex items-center gap-2 rounded-full bg-white px-3.5 py-2 text-xs font-medium text-slate-600 shadow-sm ring-1 ring-slate-200">
        <span class="relative flex size-2">
            <span class="absolute inline-flex size-full animate-ping rounded-full bg-green-500 opacity-60"></span>
            <span class="relative inline-flex size-2 rounded-full bg-green-500"></span>
        </span>
        Live data · map refreshes every 30 s
    </div>
</div>

@if ($stats['simulated'] > 0)
    <div class="mb-6 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-900" data-simulated-notice>
        <i data-lucide="flask-conical" class="mt-0.5 size-4 shrink-0"></i>
        <span><strong>{{ $stats['simulated'] }} {{ $stats['simulated'] === 1 ? 'vehicle shows' : 'vehicles show' }} simulated demo GPS data</strong> – not real positions.</span>
    </div>
@endif

{{-- KPI cards --}}
<div class="grid grid-cols-2 gap-4 lg:grid-cols-3 2xl:grid-cols-6">
    @include('partials.stat-card', ['label' => 'My Total Vehicles', 'value' => $stats['total'], 'icon' => 'truck', 'accent' => true, 'note' => 'Registered to your company'])
    @include('partials.stat-card', ['label' => 'Online Vehicles', 'value' => $stats['online'], 'icon' => 'wifi', 'tone' => 'blue', 'note' => $pct($stats['online'], $stats['total']).'% of fleet'])
    @include('partials.stat-card', ['label' => 'Offline Vehicles', 'value' => $stats['offline'], 'icon' => 'wifi-off', 'tone' => 'slate', 'note' => $pct($stats['offline'], $stats['total']).'% of fleet'])
    @include('partials.stat-card', ['label' => 'Moving Vehicles', 'value' => $stats['moving'], 'icon' => 'navigation', 'tone' => 'green', 'note' => $pct($stats['moving'], $stats['total']).'% of fleet'])
    @include('partials.stat-card', ['label' => 'Idle Vehicles', 'value' => $stats['idle'], 'icon' => 'circle-pause', 'tone' => 'amber', 'note' => $pct($stats['idle'], $stats['total']).'% of fleet'])
    @include('partials.stat-card', ['label' => 'Total Distance', 'value' => number_format($stats['distance_today']), 'unit' => 'km today', 'icon' => 'route', 'tone' => 'cyan',
        'note' => '<span class="font-semibold '.($distanceChange >= 0 ? 'text-green-700' : 'text-red-600').'">'.($distanceChange >= 0 ? '+' : '').number_format($distanceChange, 1).'%</span> vs yesterday'])
</div>

{{-- Live map + alerts --}}
<div class="mt-6 grid grid-cols-1 gap-4 xl:grid-cols-3">
    @include('partials.card', ['title' => 'Live vehicle map', 'subtitle' => 'Click a vehicle to see speed, ignition and last update', 'class' => 'xl:col-span-2',
        'link' => ['label' => 'Open live tracking', 'url' => route('client.live')]])
        <div class="mb-3 flex flex-wrap gap-2 text-xs font-semibold" role="group" aria-label="Filter map by status">
            <button type="button" data-map-filter="all" aria-pressed="true"
                    class="rounded-full border border-slate-200 px-3 py-1.5 text-slate-600 hover:border-brand-500 aria-pressed:border-brand-600 aria-pressed:bg-brand-600 aria-pressed:text-white">
                All {{ $stats['total'] }}
            </button>
            @foreach (['moving' => $stats['moving'], 'idle' => $stats['idle'], 'offline' => $stats['offline']] as $key => $count)
                <button type="button" data-map-filter="{{ $key }}" aria-pressed="false"
                        class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-3 py-1.5 text-slate-600 hover:border-brand-500 aria-pressed:border-brand-600 aria-pressed:bg-brand-600 aria-pressed:text-white">
                    <span class="size-2 rounded-full {{ $statusMeta[$key][2] }}"></span>
                    {{ $statusMeta[$key][0] }} {{ $count }}
                </button>
            @endforeach
        </div>
        <div id="live-map" class="h-[380px] overflow-hidden rounded-xl border border-slate-200 bg-slate-100 sm:h-[440px]"></div>
        <script type="application/json" data-map-data="live-map" data-refresh-url="{{ $liveDataUrl }}">@json($mapVehicles)</script>
    @include('partials.card-end')

    @include('partials.card', ['title' => 'Recent alerts', 'subtitle' => 'Latest events in your fleet', 'bodyClass' => 'px-0 pb-2',
        'link' => ['label' => 'All alerts', 'url' => route('client.alerts.index')]])
        <ul class="divide-y divide-slate-100">
            @forelse ($alerts as $alert)
                <li class="flex gap-3 px-5 py-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $severity[$alert['severity']][1] }}">
                        <i data-lucide="{{ $alert['icon'] }}" class="size-4"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="truncate text-sm font-semibold">{{ $alert['vehicle'] }}</span>
                            <span class="shrink-0 text-[11px] text-slate-400">{{ $alert['time']->diffForHumans(short: true) }}</span>
                        </div>
                        <p class="truncate text-xs text-slate-500">{{ $alert['message'] }}</p>
                        <p class="mt-0.5 text-[11px] font-semibold {{ $severity[$alert['severity']][2] }}">{{ $severity[$alert['severity']][0] }} · {{ $alert['type'] }}</p>
                    </div>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">No alerts yet. They appear when vehicles enter or leave a geofence, or stop sending data.</li>
            @endforelse
        </ul>
    @include('partials.card-end')
</div>

{{-- Charts --}}
<div class="mt-6 grid grid-cols-1 gap-4 xl:grid-cols-2">
    @include('partials.card', ['title' => 'Fleet activity today', 'subtitle' => 'Vehicles moving, idle and offline, hour by hour'])
        <div class="h-[280px]">
            <canvas data-chart="hourly-activity" aria-label="Stacked bar chart of vehicle status per hour" role="img"></canvas>
        </div>
        <script type="application/json" data-chart-data="hourly-activity">@json($hourlyActivity)</script>
    @include('partials.card-end')

    @include('partials.card', ['title' => 'Daily distance', 'subtitle' => 'Kilometres driven by the whole fleet, last 7 days'])
        <div class="h-[280px]">
            <canvas data-chart="daily-distance" aria-label="Bar chart of fleet kilometres per day" role="img"></canvas>
        </div>
        <script type="application/json" data-chart-data="daily-distance">@json($dailyDistance)</script>
    @include('partials.card-end')
</div>

{{-- Vehicle status table --}}
<div class="mt-6">
    @include('partials.card', ['title' => 'Vehicle status', 'subtitle' => 'Moving vehicles first', 'bodyClass' => 'px-0 pb-1',
        'link' => ['label' => 'All vehicles', 'url' => route('client.vehicles.index')]])
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead>
                    <tr class="border-y border-slate-100 bg-slate-50/70 text-left text-[11px] tracking-wide text-slate-500 uppercase">
                        <th class="px-5 py-2.5 font-semibold">Vehicle</th>
                        <th class="px-3 py-2.5 font-semibold">Driver</th>
                        <th class="px-3 py-2.5 font-semibold">Status</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Speed</th>
                        <th class="px-3 py-2.5 font-semibold">Ignition</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Today</th>
                        <th class="px-5 py-2.5 text-right font-semibold">Last update</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tableRows as $v)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <div class="font-semibold">{{ $v['registration'] }}</div>
                                <div class="text-xs text-slate-500">{{ $v['model'] }}</div>
                            </td>
                            <td class="px-3 py-3 text-slate-600">{{ $v['driver'] }}</td>
                            <td class="px-3 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusMeta[$v['status']][1] }}">
                                    <span class="size-1.5 rounded-full {{ $statusMeta[$v['status']][2] }}"></span>{{ $statusMeta[$v['status']][0] }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-right font-medium tabular-nums">{{ $v['speed'] }} km/h</td>
                            <td class="px-3 py-3 text-xs font-semibold {{ $v['ignition'] ? 'text-green-700' : 'text-slate-400' }}">{{ $v['ignition'] ? 'ON' : 'OFF' }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-slate-600">{{ number_format($v['distance_today'], 1) }} km</td>
                            <td class="px-5 py-3 text-right text-xs text-slate-500">
                                {{ $v['last_update'] ? $v['last_update']->diffForHumans() : 'never' }}
                                @if ($v['source'] === 'simulated')<span class="ml-1 rounded bg-amber-50 px-1 py-px text-[10px] font-semibold text-amber-800 ring-1 ring-amber-600/25">SIM</span>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">No vehicles yet. <a href="{{ route('client.vehicles.create') }}" class="font-semibold text-brand-600">Add your first vehicle</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @include('partials.card-end')
</div>
@endsection
