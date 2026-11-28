{{-- Company users: add or edit a vehicle. --}}
@extends('layouts.app')

@php $editing = $vehicle->exists; @endphp

@section('title', $editing ? 'Edit vehicle' : 'Add vehicle')

@section('content')
<div class="mb-6">
    <a href="{{ $editing ? route('client.vehicles.show', $vehicle->uid) : route('client.vehicles.index') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← {{ $editing ? $vehicle->registration_no : 'Vehicles' }}</a>
    <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $editing ? 'Edit '.$vehicle->registration_no : 'Add a vehicle' }}</h1>
</div>

<form method="POST" action="{{ $editing ? route('client.vehicles.update', $vehicle->uid) : route('client.vehicles.store') }}"
      class="max-w-3xl rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="registration_no" class="form-label">Registration (plate) number *</label>
            <input id="registration_no" name="registration_no" value="{{ old('registration_no', $vehicle->registration_no) }}" required maxlength="32" class="form-input" placeholder="DXB A 12345" @error('registration_no') aria-invalid="true" @enderror>
            @error('registration_no') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="name" class="form-label">Name / fleet number</label>
            <input id="name" name="name" value="{{ old('name', $vehicle->name) }}" class="form-input" placeholder="Truck 07">
        </div>
        <div>
            <label for="make" class="form-label">Make</label>
            <input id="make" name="make" value="{{ old('make', $vehicle->make) }}" class="form-input" placeholder="Isuzu">
        </div>
        <div>
            <label for="model" class="form-label">Model</label>
            <input id="model" name="model" value="{{ old('model', $vehicle->model) }}" class="form-input" placeholder="NPR">
        </div>
        <div>
            <label for="year" class="form-label">Year</label>
            <input id="year" name="year" type="number" value="{{ old('year', $vehicle->year) }}" class="form-input">
            @error('year') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="type" class="form-label">Type</label>
            <select id="type" name="type" class="form-input">
                @foreach (['car' => 'Car', 'van' => 'Van', 'truck' => 'Truck', 'bus' => 'Bus', 'bike' => 'Motorbike', 'other' => 'Other'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $vehicle->type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-input">
                @foreach (['active' => 'Active', 'maintenance' => 'In maintenance', 'inactive' => 'Inactive'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $vehicle->status) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="speed_limit_kmh" class="form-label">Speed limit (km/h)</label>
            <input id="speed_limit_kmh" name="speed_limit_kmh" type="number" min="10" max="250" value="{{ old('speed_limit_kmh', $vehicle->speed_limit_kmh) }}" class="form-input">
            <p class="form-hint">Used for overspeed alerts (Phase 7).</p>
            @error('speed_limit_kmh') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="mt-6 flex gap-3">
        <button type="submit" class="btn-primary">{{ $editing ? 'Save vehicle' : 'Add vehicle' }}</button>
        <a href="{{ route('client.vehicles.index') }}" class="btn-secondary">Cancel</a>
    </div>
</form>
@endsection
