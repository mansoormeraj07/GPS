{{-- Super Admin: every company with its current subscription. --}}
@extends('layouts.app')

@section('title', 'Subscriptions')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Super Admin</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Subscriptions</h1>
        <p class="mt-1 text-sm text-slate-500">Which plan each company has and when it ends. Warnings are sent 14, 7 and 1 day(s) before the end date.</p>
    </div>
    <a href="{{ route('admin.plans') }}" class="btn-secondary"><i data-lucide="package" class="size-4"></i> Manage plans</a>
</div>

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @include('partials.stat-card', ['label' => 'Active subscriptions', 'value' => $stats['active'], 'icon' => 'credit-card', 'accent' => true])
    @include('partials.stat-card', ['label' => 'Ending within 14 days', 'value' => $stats['expiring'], 'icon' => 'calendar-clock', 'tone' => 'amber'])
    @include('partials.stat-card', ['label' => 'Expired, not renewed', 'value' => $stats['expired'], 'icon' => 'circle-x', 'tone' => 'red'])
    @include('partials.stat-card', ['label' => 'Monthly revenue (MRR)', 'value' => number_format($stats['mrr'], 0), 'unit' => 'AED', 'icon' => 'trending-up', 'tone' => 'green', 'note' => 'yearly plans counted as 1/12'])
</div>

<section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <form method="GET" class="flex flex-wrap gap-3 p-5">
        <input type="search" name="search" value="{{ $search }}" placeholder="Search company…" class="form-input max-w-xs">
        <select name="filter" class="form-input w-auto" aria-label="Show">
            <option value="">All companies</option>
            <option value="expiring" @selected($filter === 'expiring')>Ending within 14 days</option>
            <option value="expired" @selected($filter === 'expired')>Expired / suspended</option>
            <option value="none" @selected($filter === 'none')>Without active subscription</option>
        </select>
        <button class="btn-secondary" type="submit"><i data-lucide="search" class="size-4"></i> Filter</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[860px] text-sm">
            <thead>
                <tr class="table-head">
                    <th class="px-5 py-2.5 font-semibold">Company</th>
                    <th class="px-3 py-2.5 font-semibold">Plan</th>
                    <th class="px-3 py-2.5 font-semibold">Ends</th>
                    <th class="px-3 py-2.5 text-right font-semibold">Vehicles</th>
                    <th class="px-3 py-2.5 text-right font-semibold">Price</th>
                    <th class="px-3 py-2.5 font-semibold">Company status</th>
                    <th class="px-5 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($companies as $company)
                    @php
                        $sub = $company->currentSubscription;
                        $days = $sub?->daysLeft($company->timezone);
                    @endphp
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.subscriptions.company', $company) }}" class="font-semibold hover:text-brand-600">{{ $company->name }}</a>
                        </td>
                        <td class="px-3 py-3">
                            @if ($sub)
                                <div class="font-medium">{{ $sub->plan?->name }}</div>
                                <div class="text-xs text-slate-500">{{ ucfirst($sub->billing_cycle) }}</div>
                            @else
                                <span class="text-slate-400">No active subscription</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            @if ($sub)
                                <div>{{ $sub->ends_on->format('d M Y') }}</div>
                                <div class="text-xs {{ $days <= 7 ? 'font-semibold text-red-600' : ($days <= 14 ? 'font-semibold text-amber-700' : 'text-slate-500') }}">
                                    {{ $days === 0 ? 'ends today' : ($days === 1 ? 'tomorrow' : $days.' days left') }}
                                </div>
                            @else
                                –
                            @endif
                        </td>
                        <td class="px-3 py-3 text-right tabular-nums">
                            <span class="{{ $sub && $company->vehicles_count > $sub->vehicle_limit ? 'font-semibold text-red-600' : '' }}">{{ $company->vehicles_count }}</span>
                            <span class="text-slate-400">/ {{ $sub?->vehicle_limit ?? $company->max_vehicles }}</span>
                        </td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ $sub ? $sub->currency.' '.number_format((float) $sub->price, 0) : '–' }}</td>
                        <td class="px-3 py-3"><span class="badge {{ $company->status->badgeClasses() }}">{{ $company->status->label() }}</span></td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('admin.subscriptions.company', $company) }}" class="btn-secondary btn-sm">Manage</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">No companies match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $companies])
</section>
@endsection
