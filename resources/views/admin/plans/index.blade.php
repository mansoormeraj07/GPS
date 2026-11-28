{{-- Super Admin: the subscription plans (price list). --}}
@extends('layouts.app')

@section('title', 'Plans')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Super Admin</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Subscription plans</h1>
        <p class="mt-1 text-sm text-slate-500">The plans you can give to client companies. Changing a plan does not change subscriptions that were already sold.</p>
    </div>
    <a href="{{ route('admin.plans.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> New plan</a>
</div>

<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
    @forelse ($plans as $plan)
        <article class="flex flex-col gap-0 rounded-2xl border bg-white p-5 shadow-sm {{ $plan->is_active ? 'border-slate-200/80' : 'border-dashed border-slate-300 opacity-75' }}">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold">{{ $plan->name }}</h2>
                    <div class="font-mono text-[11px] text-slate-500">{{ $plan->code }}</div>
                </div>
                <div class="flex flex-col items-end gap-1">
                    @if (! $plan->is_active)
                        <span class="badge bg-slate-100 text-slate-600 ring-slate-500/20">Off</span>
                    @endif
                    @if ($plan->is_trial)
                        <span class="badge bg-brand-50 text-brand-700 ring-brand-600/20">Trial</span>
                    @endif
                </div>
            </div>

            <div class="mt-4">
                <span class="text-2xl font-bold tracking-tight">{{ $plan->currency }} {{ number_format((float) $plan->price_monthly, 0) }}</span>
                <span class="text-sm text-slate-500">/ month</span>
                @if ($plan->price_yearly !== null)
                    <div class="text-xs text-slate-500">{{ $plan->currency }} {{ number_format((float) $plan->price_yearly, 0) }} / year</div>
                @endif
            </div>

            @if ($plan->description)
                <p class="mt-3 text-sm text-slate-600">{{ $plan->description }}</p>
            @endif

            <ul class="mt-4 mb-5 space-y-1.5 text-sm text-slate-700">
                <li class="flex items-center gap-2"><i data-lucide="truck" class="size-4 text-brand-500"></i> Up to {{ number_format($plan->max_vehicles) }} vehicles</li>
                <li class="flex items-center gap-2"><i data-lucide="users" class="size-4 text-brand-500"></i> Up to {{ number_format($plan->max_users) }} users</li>
                <li class="flex items-center gap-2"><i data-lucide="history" class="size-4 text-brand-500"></i> {{ $plan->history_days }} days of report history</li>
            </ul>

            <div class="mt-auto flex items-center justify-between gap-2 border-t border-slate-100 pt-4">
                <span class="text-xs text-slate-500">{{ $plan->active_count }} active {{ $plan->active_count === 1 ? 'company' : 'companies' }}</span>
                <a href="{{ route('admin.plans.edit', $plan) }}" class="btn-secondary btn-sm"><i data-lucide="pencil" class="size-3.5"></i> Edit</a>
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-500 sm:col-span-2 xl:col-span-4">
            No plans yet. <a href="{{ route('admin.plans.create') }}" class="font-semibold text-brand-600">Create the first plan</a>.
        </div>
    @endforelse
</div>
@endsection
