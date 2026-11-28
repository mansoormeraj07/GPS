{{-- Super Admin: create or edit a subscription plan. --}}
@extends('layouts.app')

@section('title', $plan->exists ? 'Edit plan' : 'New plan')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.plans') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← Plans</a>
    <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $plan->exists ? 'Edit plan: '.$plan->name : 'New plan' }}</h1>
</div>

<div class="grid gap-6 xl:grid-cols-5">
    <form method="POST" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}"
          class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm xl:col-span-3" novalidate>
        @csrf
        @if ($plan->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="form-label">Plan name *</label>
                <input id="name" name="name" value="{{ old('name', $plan->name) }}" required maxlength="80" class="form-input" placeholder="Business">
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="code" class="form-label">Code *</label>
                <input id="code" name="code" value="{{ old('code', $plan->code) }}" required maxlength="40" class="form-input font-mono" placeholder="business">
                <p class="form-hint">Short name used in the API. Small letters, numbers, - and _.</p>
                @error('code') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="description" class="form-label">Description</label>
                <input id="description" name="description" value="{{ old('description', $plan->description) }}" maxlength="500" class="form-input" placeholder="For growing fleets">
                @error('description') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="price_monthly" class="form-label">Price per month *</label>
                <input id="price_monthly" name="price_monthly" type="number" step="0.01" min="0" value="{{ old('price_monthly', $plan->price_monthly) }}" required class="form-input">
                @error('price_monthly') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="price_yearly" class="form-label">Price per year</label>
                <input id="price_yearly" name="price_yearly" type="number" step="0.01" min="0" value="{{ old('price_yearly', $plan->price_yearly) }}" class="form-input">
                <p class="form-hint">Empty = 12 × the monthly price.</p>
                @error('price_yearly') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="currency" class="form-label">Currency *</label>
                <input id="currency" name="currency" value="{{ old('currency', $plan->currency) }}" required maxlength="3" class="form-input uppercase">
                @error('currency') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="sort_order" class="form-label">Order in lists</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $plan->sort_order ?? 0) }}" class="form-input">
            </div>

            <div>
                <label for="max_vehicles" class="form-label">Vehicle limit *</label>
                <input id="max_vehicles" name="max_vehicles" type="number" min="1" value="{{ old('max_vehicles', $plan->max_vehicles) }}" required class="form-input">
                @error('max_vehicles') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="max_users" class="form-label">User limit *</label>
                <input id="max_users" name="max_users" type="number" min="1" value="{{ old('max_users', $plan->max_users) }}" required class="form-input">
                @error('max_users') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="history_days" class="form-label">Report history (days) *</label>
                <input id="history_days" name="history_days" type="number" min="1" value="{{ old('history_days', $plan->history_days) }}" required class="form-input">
                <p class="form-hint">How far back this plan's customers can run reports.</p>
                @error('history_days') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-3 sm:col-span-2">
                <label class="flex items-center gap-3 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="size-4 rounded border-slate-300 text-brand-600" @checked(old('is_active', $plan->is_active))>
                    <span><strong>Available</strong> – can be given to companies</span>
                </label>
                <label class="flex items-center gap-3 text-sm">
                    <input type="hidden" name="is_trial" value="0">
                    <input type="checkbox" name="is_trial" value="1" class="size-4 rounded border-slate-300 text-brand-600" @checked(old('is_trial', $plan->is_trial))>
                    <span><strong>Trial plan</strong> – companies on this plan show as "Trial"</span>
                </label>
            </div>
        </div>

        <div class="mt-6 flex gap-3">
            <button type="submit" class="btn-primary">{{ $plan->exists ? 'Save plan' : 'Create plan' }}</button>
            <a href="{{ route('admin.plans') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>

    @if ($plan->exists)
        <aside class="space-y-4 xl:col-span-2">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 text-sm text-slate-600 shadow-sm">
                <h2 class="mb-2 text-[15px] font-semibold text-slate-900">Good to know</h2>
                <p>Companies that already have this plan keep the limits and price of their subscription. To give them the new limits, open the company's subscription and change it there.</p>
            </div>
            <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" class="rounded-2xl border border-red-200 bg-white p-5 shadow-sm"
                  onsubmit="return confirm(@js('Delete the plan '.$plan->name.'?'))">
                @csrf
                @method('DELETE')
                <h2 class="mb-1 text-[15px] font-semibold">Delete plan</h2>
                <p class="mb-3 text-sm text-slate-600">Only possible if no company has ever had this plan. Otherwise untick "Available".</p>
                <button type="submit" class="btn-danger btn-sm"><i data-lucide="trash-2" class="size-3.5"></i> Delete</button>
            </form>
        </aside>
    @endif
</div>
@endsection
