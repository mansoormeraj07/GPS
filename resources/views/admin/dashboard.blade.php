{{-- A. SUPER ADMIN DASHBOARD – platform-wide overview. Real data: App\Dashboard\DashboardData. --}}
@extends('layouts.app')

@section('title', 'Super Admin Dashboard')

@section('content')
@php
    $pct = fn ($part, $whole) => $whole ? round($part / $whole * 100) : 0;
    $toneClasses = [
        'blue' => 'bg-brand-50 text-brand-600',
        'green' => 'bg-green-50 text-green-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'red' => 'bg-red-50 text-red-600',
    ];
    $statusBadge = [
        'active' => ['Active', 'bg-green-50 text-green-700 ring-green-600/20'],
        'trial' => ['Trial', 'bg-brand-50 text-brand-700 ring-brand-600/20'],
        'past_due' => ['Past due', 'bg-amber-50 text-amber-800 ring-amber-600/25'],
        'suspended' => ['Suspended', 'bg-red-50 text-red-700 ring-red-600/20'],
        'cancelled' => ['Cancelled', 'bg-slate-100 text-slate-600 ring-slate-500/20'],
    ];
@endphp

{{-- Page heading --}}
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Super Admin</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Platform overview</h1>
        <p class="mt-1 text-sm text-slate-500">All companies, vehicles and GPS devices on TrackPro GPS</p>
    </div>
    <div class="flex items-center gap-2 rounded-full bg-white px-3.5 py-2 text-xs font-medium text-slate-600 shadow-sm ring-1 ring-slate-200">
        <i data-lucide="shield-check" class="size-4 text-brand-600"></i>
        Live data · updated {{ now()->format('H:i') }} UTC
    </div>
</div>

{{-- KPI cards --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
    @include('partials.stat-card', ['label' => 'Total Companies', 'value' => number_format($stats['companies']), 'icon' => 'building-2', 'accent' => true,
        'note' => '+'.$stats['companies_new_this_month'].' this month · '.$stats['trial_companies'].' on trial'])
    @include('partials.stat-card', ['label' => 'Total Clients', 'value' => number_format($stats['clients']), 'icon' => 'users', 'tone' => 'navy',
        'note' => 'User accounts across all companies · <span class="font-semibold text-green-700">+'.$stats['clients_new_this_month'].'</span> this month'])
    @include('partials.stat-card', ['label' => 'Total Vehicles', 'value' => number_format($stats['vehicles']), 'icon' => 'truck', 'tone' => 'blue',
        'note' => '<span class="font-semibold text-green-700">+'.$stats['vehicles_added_this_month'].'</span> added this month'])
    @include('partials.stat-card', ['label' => 'Online Vehicles', 'value' => number_format($stats['online']), 'icon' => 'wifi', 'tone' => 'green',
        'note' => $pct($stats['online'], $stats['vehicles']).'% of all vehicles'])
    @include('partials.stat-card', ['label' => 'Offline Vehicles', 'value' => number_format($stats['offline']), 'icon' => 'wifi-off', 'tone' => 'slate',
        'note' => $pct($stats['offline'], $stats['vehicles']).'% of all vehicles'])
    @include('partials.stat-card', ['label' => 'Active Subscriptions', 'value' => number_format($stats['active_subscriptions']), 'icon' => 'credit-card', 'tone' => 'violet',
        'note' => '<span class="font-semibold text-amber-700">'.$stats['past_due_subscriptions'].' past due</span> · AED '.number_format($stats['monthly_recurring_revenue']).'/month'])
</div>

{{-- Charts row --}}
<div class="mt-6 grid grid-cols-1 gap-4 xl:grid-cols-3">
    @include('partials.card', ['title' => 'Vehicles on the platform', 'subtitle' => 'Total tracked vehicles at the end of each month', 'class' => 'xl:col-span-2'])
        <div class="h-[280px]">
            <canvas data-chart="vehicle-growth" aria-label="Line chart of total vehicles per month" role="img"></canvas>
        </div>
        <script type="application/json" data-chart-data="vehicle-growth">@json($vehicleGrowth)</script>
    @include('partials.card-end')

    @include('partials.card', ['title' => 'Companies by plan', 'subtitle' => 'Current subscription plan of each company'])
        <div class="h-[280px]">
            <canvas data-chart="companies-by-plan" aria-label="Bar chart of companies per plan" role="img"></canvas>
        </div>
        <script type="application/json" data-chart-data="companies-by-plan">@json($companiesByPlan)</script>
    @include('partials.card-end')
</div>

{{-- GPS device statistics + recent activity --}}
<div class="mt-6 grid grid-cols-1 gap-4 xl:grid-cols-5">
    @include('partials.card', ['title' => 'GPS device statistics', 'subtitle' => number_format($deviceStats['total']).' devices owned by the platform', 'class' => 'xl:col-span-3',
        'link' => ['label' => 'Manage devices', 'url' => route('admin.devices')]])
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="flex items-center gap-2 text-xs font-medium text-slate-500"><i data-lucide="radio" class="size-4 text-green-600"></i> Reporting now</div>
                <div class="mt-1 text-xl font-bold">{{ number_format($deviceStats['reporting_now']) }}</div>
                <div class="text-[11px] text-slate-500">sent data in the last 10 min</div>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="flex items-center gap-2 text-xs font-medium text-slate-500"><i data-lucide="triangle-alert" class="size-4 text-amber-600"></i> Silent over 24 h</div>
                <div class="mt-1 text-xl font-bold">{{ number_format($deviceStats['silent_over_24h']) }}</div>
                <div class="text-[11px] text-slate-500">installed, but no data</div>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="flex items-center gap-2 text-xs font-medium text-slate-500"><i data-lucide="smartphone" class="size-4 text-brand-600"></i> Active SIM cards</div>
                <div class="mt-1 text-xl font-bold">{{ number_format($deviceStats['sim_cards_active']) }}</div>
                <div class="text-[11px] text-slate-500">in devices or in stock</div>
            </div>
        </div>

        <div class="mt-5 grid gap-6 lg:grid-cols-2">
            <div>
                <h3 class="mb-2 text-xs font-semibold text-slate-700">Devices by status</h3>
                <div class="h-[190px]">
                    <canvas data-chart="device-status" aria-label="Bar chart of GPS devices by status" role="img"></canvas>
                </div>
                <script type="application/json" data-chart-data="device-status">@json($deviceStats['by_status'])</script>
            </div>
            <div>
                <h3 class="mb-2 text-xs font-semibold text-slate-700">Devices by model</h3>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-[11px] tracking-wide text-slate-500 uppercase">
                            <th class="py-2 font-semibold">Model</th>
                            <th class="py-2 text-right font-semibold">Devices</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($deviceStats['models'] as $model)
                            <tr>
                                <td class="py-2.5">
                                    <div class="font-medium">{{ $model['model'] }}</div>
                                    <div class="text-xs text-slate-500">{{ $model['protocol'] }}</div>
                                </td>
                                <td class="py-2.5 text-right font-semibold tabular-nums">{{ number_format($model['count']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @include('partials.card-end')

    @include('partials.card', ['title' => 'Recent activities', 'subtitle' => 'Latest events across the platform', 'class' => 'xl:col-span-2',
        'link' => ['label' => 'Audit log', 'url' => route('admin.audit')], 'bodyClass' => 'px-0 pb-2'])
        <ul class="divide-y divide-slate-100">
            @forelse ($activities as $activity)
                <li class="flex gap-3 px-5 py-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $toneClasses[$activity['tone']] }}">
                        <i data-lucide="{{ $activity['icon'] }}" class="size-4"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="truncate text-sm font-semibold">{{ $activity['title'] }}</span>
                            <span class="shrink-0 text-[11px] text-slate-400">{{ $activity['time']->diffForHumans(short: true) }}</span>
                        </div>
                        <p class="truncate text-xs text-slate-500">{{ $activity['detail'] }}</p>
                    </div>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">No activity yet.</li>
            @endforelse
        </ul>
    @include('partials.card-end')
</div>

{{-- Largest companies --}}
<div class="mt-6">
    @include('partials.card', ['title' => 'Largest companies', 'subtitle' => 'By number of tracked vehicles', 'bodyClass' => 'px-0 pb-1',
        'link' => ['label' => 'All companies', 'url' => route('admin.companies')]])
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead>
                    <tr class="border-y border-slate-100 bg-slate-50/70 text-left text-[11px] tracking-wide text-slate-500 uppercase">
                        <th class="px-5 py-2.5 font-semibold">Company</th>
                        <th class="px-3 py-2.5 font-semibold">Plan</th>
                        <th class="px-3 py-2.5 font-semibold">Status</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Vehicles</th>
                        <th class="px-5 py-2.5 font-semibold">Online now</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($topCompanies as $company)
                        @php $online = $pct($company['online'], $company['vehicles']); @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-navy-900 text-[11px] font-bold text-white">
                                        {{ implode('', array_map(fn ($w) => $w[0], array_slice(explode(' ', $company['name']), 0, 2))) }}
                                    </span>
                                    <span class="font-semibold">{{ $company['name'] }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-slate-600">{{ $company['plan'] }}</td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusBadge[$company['status']][1] }}">
                                    {{ $statusBadge[$company['status']][0] }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-right font-semibold tabular-nums">{{ number_format($company['vehicles']) }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="h-1.5 w-28 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-brand-500" style="width: {{ $online }}%"></div>
                                    </div>
                                    <span class="text-xs font-medium text-slate-600 tabular-nums">{{ $company['online'] }} ({{ $online }}%)</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No companies yet. <a href="{{ route('admin.companies.create') }}" class="font-semibold text-brand-600">Register the first company</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @include('partials.card-end')
</div>
@endsection
