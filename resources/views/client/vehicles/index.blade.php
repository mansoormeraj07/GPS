{{-- Company users: the company's vehicles with their GPS device and driver. --}}
@extends('layouts.app')

@section('title', 'Vehicles')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">{{ $company->name }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Vehicles</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $total }} of {{ $company->max_vehicles }} vehicles allowed by your plan</p>
    </div>
    @can('create', \App\Models\Vehicle::class)
        <a href="{{ route('client.vehicles.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Add vehicle</a>
    @endcan
</div>

<section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <form method="GET" class="flex gap-3 p-5">
        <input type="search" name="search" value="{{ $search }}" placeholder="Plate number or name…" class="form-input max-w-xs">
        <button class="btn-secondary" type="submit"><i data-lucide="search" class="size-4"></i> Search</button>
    </form>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[820px] text-sm">
            <thead>
                <tr class="table-head">
                    <th class="px-5 py-2.5 font-semibold">Vehicle</th>
                    <th class="px-3 py-2.5 font-semibold">Type</th>
                    <th class="px-3 py-2.5 font-semibold">Driver</th>
                    <th class="px-3 py-2.5 font-semibold">GPS device</th>
                    <th class="px-3 py-2.5 font-semibold">Connection</th>
                    <th class="px-5 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($vehicles as $vehicle)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3">
                            <a href="{{ route('client.vehicles.show', $vehicle->uid) }}" class="font-semibold text-slate-900 hover:text-brand-600">{{ $vehicle->registration_no }}</a>
                            <div class="text-xs text-slate-500">{{ trim($vehicle->make.' '.$vehicle->model) ?: ($vehicle->name ?? '') }}</div>
                        </td>
                        <td class="px-3 py-3 capitalize">{{ $vehicle->type }}
                            @if ($vehicle->status !== 'active')
                                <span class="ml-1 badge bg-slate-100 text-slate-600 ring-slate-500/20">{{ ucfirst($vehicle->status) }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">{{ $vehicle->currentDriver?->name ?? '—' }}</td>
                        <td class="px-3 py-3 font-mono text-xs">{{ $vehicle->gpsDevice?->imei ?? '—' }}</td>
                        <td class="px-3 py-3">@include('partials.connection-badge', ['device' => $vehicle->gpsDevice])</td>
                        <td class="px-5 py-3 text-right"><a href="{{ route('client.vehicles.show', $vehicle->uid) }}" class="btn-secondary btn-sm">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No vehicles yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $vehicles])
</section>
@endsection
