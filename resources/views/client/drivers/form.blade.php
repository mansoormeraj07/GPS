{{-- Company users: add or edit a driver. --}}
@extends('layouts.app')

@php $editing = $driver->exists; @endphp

@section('title', $editing ? 'Edit driver' : 'Add driver')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <a href="{{ route('client.drivers.index') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← Drivers</a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $editing ? 'Edit '.$driver->name : 'Add a driver' }}</h1>
    </div>
    @if ($editing)
        @can('delete', $driver)
            <form method="POST" action="{{ route('client.drivers.destroy', $driver->uid) }}" onsubmit="return confirm('Remove this driver? Their history is kept.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger"><i data-lucide="trash-2" class="size-4"></i> Remove driver</button>
            </form>
        @endcan
    @endif
</div>

<div class="grid max-w-5xl gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ $editing ? route('client.drivers.update', $driver->uid) : route('client.drivers.store') }}"
          class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-2" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="form-label">Full name *</label>
                <input id="name" name="name" value="{{ old('name', $driver->name) }}" required class="form-input" @error('name') aria-invalid="true" @enderror>
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone" class="form-label">Mobile number</label>
                <input id="phone" name="phone" value="{{ old('phone', $driver->phone) }}" class="form-input" placeholder="+9715…">
            </div>
            <div>
                <label for="email" class="form-label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $driver->email) }}" class="form-input">
                @error('email') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="license_no" class="form-label">Driving licence number</label>
                <input id="license_no" name="license_no" value="{{ old('license_no', $driver->license_no) }}" class="form-input font-mono">
                @error('license_no') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="license_expiry" class="form-label">Licence expiry date</label>
                <input id="license_expiry" name="license_expiry" type="date" value="{{ old('license_expiry', $driver->license_expiry?->format('Y-m-d')) }}" class="form-input">
            </div>
            <div>
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-input">
                    <option value="active" @selected(old('status', $driver->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $driver->status) === 'inactive')>Inactive (removed from any vehicle)</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="notes" class="form-label">Notes</label>
                <textarea id="notes" name="notes" rows="2" class="form-input h-auto py-2">{{ old('notes', $driver->notes) }}</textarea>
            </div>
        </div>
        <div class="mt-6 flex gap-3">
            <button type="submit" class="btn-primary">{{ $editing ? 'Save driver' : 'Add driver' }}</button>
            <a href="{{ route('client.drivers.index') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>

    @if ($editing)
        <section class="h-fit rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <h2 class="px-5 pt-5 pb-3 text-[15px] font-semibold">Vehicle history</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($history ?? [] as $h)
                    <li class="px-5 py-3">
                        <div class="font-medium">{{ $h->vehicle?->registration_no }}</div>
                        <div class="text-xs text-slate-500">{{ $h->assigned_at?->format('d M Y') }} → {{ $h->unassigned_at?->format('d M Y') ?? 'now' }}</div>
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-slate-500">Never assigned.</li>
                @endforelse
            </ul>
        </section>
    @endif
</div>
@endsection
