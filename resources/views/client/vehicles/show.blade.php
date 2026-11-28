{{-- Company users: one vehicle – details, GPS device, driver, history. --}}
@extends('layouts.app')

@section('title', $vehicle->registration_no)

@section('content')
@php $device = $vehicle->gpsDevice; @endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <a href="{{ route('client.vehicles.index') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← Vehicles</a>
        <h1 class="mt-2 flex flex-wrap items-center gap-3 text-2xl font-bold tracking-tight">
            {{ $vehicle->registration_no }}
            @include('partials.connection-badge', ['device' => $device])
        </h1>
        <p class="mt-1 text-sm text-slate-500">{{ trim(($vehicle->make ?? '').' '.($vehicle->model ?? '').' '.($vehicle->year ?? '')) ?: 'No make/model' }} · {{ ucfirst($vehicle->type) }} · {{ ucfirst($vehicle->status) }}</p>
    </div>
    <div class="flex gap-2">
        @can('update', $vehicle)
            <a href="{{ route('client.vehicles.edit', $vehicle->uid) }}" class="btn-secondary"><i data-lucide="pencil" class="size-4"></i> Edit</a>
        @endcan
        @can('delete', $vehicle)
            <form method="POST" action="{{ route('client.vehicles.destroy', $vehicle->uid) }}" onsubmit="return confirm('Delete this vehicle? Its trips and GPS history are kept; its GPS device becomes a spare device.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger"><i data-lucide="trash-2" class="size-4"></i> Delete</button>
            </form>
        @endcan
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    {{-- GPS device --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <h2 class="flex items-center gap-2 text-[15px] font-semibold"><i data-lucide="cpu" class="size-4 text-brand-600"></i> GPS device</h2>

        @if ($device)
            <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                <dt class="text-slate-500">IMEI</dt><dd class="font-mono font-semibold">{{ $device->imei }}</dd>
                <dt class="text-slate-500">Model</dt><dd>{{ $device->displayName() }}</dd>
                <dt class="text-slate-500">Connection</dt><dd>@include('partials.connection-badge', ['device' => $device])</dd>
                <dt class="text-slate-500">Last data</dt><dd>{{ $device->last_seen_at?->diffForHumans() ?? 'Never' }}</dd>
                <dt class="text-slate-500">Last position</dt>
                <dd class="font-mono text-xs">
                    @if ($lastPosition)
                        {{ number_format($lastPosition->latitude, 5) }}, {{ number_format($lastPosition->longitude, 5) }}
                        <span class="badge ml-1 {{ $lastPosition->source === 'simulated' ? 'bg-amber-50 text-amber-800 ring-amber-600/25' : 'bg-green-50 text-green-700 ring-green-600/20' }}">{{ $lastPosition->source }}</span>
                    @else
                        —
                    @endif
                </dd>
            </dl>
            @can('assign', $vehicle)
                <form method="POST" action="{{ route('client.vehicles.device.remove', $vehicle->uid) }}" class="mt-5" onsubmit="return confirm('Remove the GPS device from this vehicle?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-secondary"><i data-lucide="unplug" class="size-4"></i> Remove device</button>
                </form>
            @endcan
        @else
            <p class="mt-3 text-sm text-slate-500">No GPS device installed. This vehicle cannot be tracked yet.</p>
        @endif

        @can('assign', $vehicle)
            <form method="POST" action="{{ route('client.vehicles.device', $vehicle->uid) }}" class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-5">
                @csrf
                <select name="device" class="form-input flex-1" required aria-label="Spare device">
                    <option value="">{{ $spareDevices->isEmpty() ? 'No spare devices – ask '.app(\App\Branding\Branding::class)->name().' for one' : ($device ? 'Swap for a spare device…' : 'Choose a spare device…') }}</option>
                    @foreach ($spareDevices as $spare)
                        <option value="{{ $spare->uid }}">{{ $spare->imei }} · {{ $spare->displayName() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-primary" @disabled($spareDevices->isEmpty())><i data-lucide="plug" class="size-4"></i> Install</button>
                @error('device') <p class="form-error w-full">{{ $message }}</p> @enderror
            </form>
        @endcan
    </section>

    {{-- Driver --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <h2 class="flex items-center gap-2 text-[15px] font-semibold"><i data-lucide="id-card" class="size-4 text-brand-600"></i> Driver</h2>

        @if ($vehicle->currentDriver)
            <div class="mt-4 flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-full bg-navy-900 text-white"><i data-lucide="user-round" class="size-5"></i></span>
                <div>
                    <div class="font-semibold">{{ $vehicle->currentDriver->name }}</div>
                    <div class="text-xs text-slate-500">{{ $vehicle->currentDriver->phone ?? 'No phone' }} · licence {{ $vehicle->currentDriver->license_no ?? '—' }}</div>
                </div>
            </div>
        @else
            <p class="mt-3 text-sm text-slate-500">No driver assigned.</p>
        @endif

        @can('assign', $vehicle)
            <form method="POST" action="{{ route('client.vehicles.driver', $vehicle->uid) }}" class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-5">
                @csrf
                <select name="driver" class="form-input flex-1" aria-label="Driver">
                    <option value="">— No driver —</option>
                    @foreach ($drivers as $driver)
                        <option value="{{ $driver->uid }}" @selected($vehicle->current_driver_id === $driver->id)>
                            {{ $driver->name }}{{ $driver->currentVehicle && $driver->currentVehicle->id !== $vehicle->id ? ' (now on '.$driver->currentVehicle->registration_no.')' : '' }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn-primary">Save driver</button>
                @error('driver') <p class="form-error w-full">{{ $message }}</p> @enderror
            </form>
            <p class="mt-2 text-xs text-slate-500">A driver drives one vehicle at a time; choosing a driver from another vehicle moves them here.</p>
        @endcan
    </section>

    {{-- Histories --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <h2 class="px-5 pt-5 pb-3 text-[15px] font-semibold">Driver history</h2>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($driverHistory as $h)
                <li class="flex justify-between gap-3 px-5 py-3">
                    <span class="font-medium">{{ $h->driver?->name ?? 'Removed driver' }}</span>
                    <span class="text-xs text-slate-500">{{ $h->assigned_at?->format('d M Y H:i') }} → {{ $h->unassigned_at?->format('d M Y H:i') ?? 'now' }}</span>
                </li>
            @empty
                <li class="px-5 py-6 text-center text-slate-500">No drivers yet.</li>
            @endforelse
        </ul>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <h2 class="px-5 pt-5 pb-3 text-[15px] font-semibold">GPS device history</h2>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($deviceHistory as $h)
                <li class="flex justify-between gap-3 px-5 py-3">
                    <span class="font-mono text-xs font-medium">{{ $h->device?->imei }}</span>
                    <span class="text-xs text-slate-500">{{ $h->assigned_at?->format('d M Y H:i') }} → {{ $h->unassigned_at?->format('d M Y H:i') ?? 'now' }}</span>
                </li>
            @empty
                <li class="px-5 py-6 text-center text-slate-500">No devices yet.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
