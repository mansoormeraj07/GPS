{{-- Company users: their own company's subscription (read-only). --}}
@extends('layouts.app')

@section('title', 'Subscription')

@section('content')
@php $days = $current?->daysLeft($company->timezone); @endphp

<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight">Subscription</h1>
    <p class="mt-1 text-sm text-slate-500">Your {{ app(\App\Branding\Branding::class)->name() }} plan. To renew or change it, please contact us.</p>
</div>

<div class="grid gap-6 xl:grid-cols-5">
    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm xl:col-span-3">
        @if ($current)
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Current plan</p>
                    <div class="mt-1 text-2xl font-bold">{{ $current->plan?->name }}</div>
                    <div class="text-sm text-slate-500">
                        {{ ucfirst($current->billing_cycle) }}
                        @if (auth()->user()->hasRole(\App\Enums\Role::CompanyAdmin)) · {{ $current->currency }} {{ number_format((float) $current->price, 2) }} @endif
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-sm text-slate-500">Valid until</div>
                    <div class="text-lg font-semibold">{{ $current->ends_on->format('d M Y') }}</div>
                    <div class="text-sm font-semibold {{ $days <= 7 ? 'text-red-600' : ($days <= 14 ? 'text-amber-700' : 'text-green-700') }}">
                        {{ $days === 0 ? 'Ends today' : ($days === 1 ? 'Ends tomorrow' : $days.' days left') }}
                    </div>
                </div>
            </div>

            <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                @foreach ([['Vehicles', $vehicleCount, $current->vehicle_limit, 'truck'], ['Users', $userCount, $current->user_limit, 'users']] as [$label, $used, $limit, $icon])
                    @php $pct = $limit ? min(100, round($used / $limit * 100)) : 0; @endphp
                    <div class="rounded-xl border border-slate-200 p-4">
                        <dt class="flex items-center justify-between text-sm text-slate-500">
                            <span class="flex items-center gap-2"><i data-lucide="{{ $icon }}" class="size-4"></i> {{ $label }}</span>
                            <span class="font-semibold tabular-nums text-slate-900">{{ $used }} / {{ $limit }}</span>
                        </dt>
                        <dd class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $used >= $limit ? 'bg-amber-500' : 'bg-brand-500' }}" style="width: {{ $pct }}%"></div>
                        </dd>
                        @if ($used >= $limit)
                            <p class="mt-2 text-xs text-amber-800">Limit reached – you cannot add more {{ strtolower($label) }} on this plan.</p>
                        @endif
                    </div>
                @endforeach
            </dl>
            <p class="mt-4 text-sm text-slate-500">Reports can look back {{ $current->plan?->history_days }} days.</p>
        @else
            <p class="text-sm text-slate-600">Your company has no active subscription at the moment. Please contact us to choose a plan.</p>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm xl:col-span-2">
        <h2 class="px-5 pt-5 pb-3 text-[15px] font-semibold">History</h2>
        <ul class="divide-y divide-slate-100">
            @forelse ($history as $sub)
                <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                    <div>
                        <div class="font-medium">{{ $sub->plan?->name }}</div>
                        <div class="text-xs text-slate-500">{{ $sub->starts_on->format('d M Y') }} – {{ $sub->ends_on->format('d M Y') }}</div>
                    </div>
                    <span class="badge {{ $sub->status->badgeClasses() }}">{{ $sub->status->label() }}</span>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">No subscriptions yet.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
