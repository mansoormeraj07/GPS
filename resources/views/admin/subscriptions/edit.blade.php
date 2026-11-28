{{-- Super Admin: change dates, limits or price of one subscription. --}}
@extends('layouts.app')

@section('title', 'Change subscription')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.subscriptions.company', $company) }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← {{ $company->name }}</a>
    <h1 class="mt-2 text-2xl font-bold tracking-tight">Change subscription</h1>
    <p class="mt-1 text-sm text-slate-500">{{ $subscription->plan?->name }} · <span class="badge {{ $subscription->status->badgeClasses() }}">{{ $subscription->status->label() }}</span></p>
</div>

<form method="POST" action="{{ route('admin.subscriptions.update', $subscription->uid) }}" class="max-w-2xl rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm" novalidate>
    @csrf
    @method('PUT')

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="starts_on" class="form-label">Starts *</label>
            <input id="starts_on" name="starts_on" type="date" value="{{ old('starts_on', $subscription->starts_on->toDateString()) }}" class="form-input" required>
            @error('starts_on') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="ends_on" class="form-label">Last day *</label>
            <input id="ends_on" name="ends_on" type="date" value="{{ old('ends_on', $subscription->ends_on->toDateString()) }}" class="form-input" required>
            <p class="form-hint">A new end date resets the expiry warnings.</p>
            @error('ends_on') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="billing_cycle" class="form-label">Billing *</label>
            <select id="billing_cycle" name="billing_cycle" class="form-input">
                @foreach (['monthly' => 'Monthly', 'yearly' => 'Yearly', 'custom' => 'Custom'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('billing_cycle', $subscription->billing_cycle) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="price" class="form-label">Price ({{ $subscription->currency }})</label>
            <input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $subscription->price) }}" class="form-input">
            @error('price') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="vehicle_limit" class="form-label">Vehicle limit</label>
            <input id="vehicle_limit" name="vehicle_limit" type="number" min="1" value="{{ old('vehicle_limit', $subscription->vehicle_limit) }}" class="form-input">
            @error('vehicle_limit') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="user_limit" class="form-label">User limit</label>
            <input id="user_limit" name="user_limit" type="number" min="1" value="{{ old('user_limit', $subscription->user_limit) }}" class="form-input">
            @error('user_limit') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="notes" class="form-label">Notes</label>
            <input id="notes" name="notes" value="{{ old('notes', $subscription->notes) }}" maxlength="1000" class="form-input">
        </div>
    </div>

    <div class="mt-6 flex gap-3">
        <button type="submit" class="btn-primary">Save</button>
        <a href="{{ route('admin.subscriptions.company', $company) }}" class="btn-secondary">Cancel</a>
    </div>
</form>
@endsection
