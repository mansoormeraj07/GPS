{{-- Super Admin: add or edit a SIM card. --}}
@extends('layouts.app')

@php $editing = $sim->exists; @endphp

@section('title', $editing ? 'Edit SIM' : 'Add SIM')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.sims') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← SIM cards</a>
    <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $editing ? 'Edit SIM '.$sim->phone_number : 'Add a SIM card' }}</h1>
</div>

<form method="POST" action="{{ $editing ? route('admin.sims.update', $sim) : route('admin.sims.store') }}" class="max-w-2xl rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="phone_number" class="form-label">SIM number *</label>
            <input id="phone_number" name="phone_number" value="{{ old('phone_number', $sim->phone_number) }}" placeholder="+971501234567" class="form-input font-mono" @error('phone_number') aria-invalid="true" @enderror>
            @error('phone_number') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="iccid" class="form-label">ICCID</label>
            <input id="iccid" name="iccid" value="{{ old('iccid', $sim->iccid) }}" class="form-input font-mono" @error('iccid') aria-invalid="true" @enderror>
            <p class="form-hint">The long number printed on the SIM card.</p>
            @error('iccid') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="provider" class="form-label">Provider</label>
            <input id="provider" name="provider" value="{{ old('provider', $sim->provider) }}" placeholder="e.g. e& (Etisalat), du" class="form-input">
        </div>
        <div>
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-input">
                @foreach (['active' => 'Active', 'suspended' => 'Suspended', 'cancelled' => 'Cancelled'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $sim->status) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="apn" class="form-label">APN</label>
            <input id="apn" name="apn" value="{{ old('apn', $sim->apn) }}" class="form-input font-mono">
            <p class="form-hint">Mobile data access point from the provider; the tracker needs it.</p>
        </div>
        <div>
            <label for="apn_username" class="form-label">APN username</label>
            <input id="apn_username" name="apn_username" value="{{ old('apn_username', $sim->apn_username) }}" class="form-input">
        </div>
        <div>
            <label for="apn_password" class="form-label">APN password</label>
            <input id="apn_password" name="apn_password" type="password" autocomplete="off" class="form-input">
            <p class="form-hint">{{ $editing ? 'Leave empty to keep the current one. ' : '' }}Stored encrypted.</p>
        </div>
        <div class="sm:col-span-2">
            <label for="notes" class="form-label">Notes</label>
            <textarea id="notes" name="notes" rows="2" class="form-input h-auto py-2">{{ old('notes', $sim->notes) }}</textarea>
        </div>
    </div>
    <div class="mt-6 flex gap-3">
        <button type="submit" class="btn-primary">{{ $editing ? 'Save SIM' : 'Add SIM' }}</button>
        <a href="{{ route('admin.sims') }}" class="btn-secondary">Cancel</a>
    </div>
</form>
@endsection
