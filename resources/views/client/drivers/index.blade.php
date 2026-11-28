{{-- Company users: the company's drivers. --}}
@extends('layouts.app')

@section('title', 'Drivers')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">Drivers</h1>
        <p class="mt-1 text-sm text-slate-500">Assign drivers to vehicles on each vehicle's page</p>
    </div>
    @can('create', \App\Models\Driver::class)
        <a href="{{ route('client.drivers.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Add driver</a>
    @endcan
</div>

<section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <form method="GET" class="flex gap-3 p-5">
        <input type="search" name="search" value="{{ $search }}" placeholder="Name, phone or licence…" class="form-input max-w-xs">
        <button class="btn-secondary" type="submit"><i data-lucide="search" class="size-4"></i> Search</button>
    </form>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-sm">
            <thead>
                <tr class="table-head">
                    <th class="px-5 py-2.5 font-semibold">Driver</th>
                    <th class="px-3 py-2.5 font-semibold">Licence</th>
                    <th class="px-3 py-2.5 font-semibold">Vehicle now</th>
                    <th class="px-3 py-2.5 font-semibold">Status</th>
                    <th class="px-5 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($drivers as $driver)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3"><div class="font-semibold">{{ $driver->name }}</div><div class="text-xs text-slate-500">{{ $driver->phone }}</div></td>
                        <td class="px-3 py-3">
                            <div class="font-mono text-xs">{{ $driver->license_no ?? '—' }}</div>
                            @if ($driver->license_expiry)
                                <div class="text-xs {{ $driver->licenseExpiresSoon() ? 'font-semibold text-red-600' : 'text-slate-500' }}">expires {{ $driver->license_expiry->format('d M Y') }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            @if ($driver->currentVehicle)
                                <a href="{{ route('client.vehicles.show', $driver->currentVehicle->uid) }}" class="hover:text-brand-600">{{ $driver->currentVehicle->registration_no }}</a>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-3"><span class="badge {{ $driver->status === 'active' ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">{{ ucfirst($driver->status) }}</span></td>
                        <td class="px-5 py-3 text-right">
                            @can('update', $driver)
                                <a href="{{ route('client.drivers.edit', $driver->uid) }}" class="btn-secondary btn-sm">Edit</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No drivers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $drivers])
</section>
@endsection
