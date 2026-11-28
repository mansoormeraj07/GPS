{{-- Super Admin: SIM cards. --}}
@extends('layouts.app')

@section('title', 'SIM Cards')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Super Admin · Hardware</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">SIM cards</h1>
        <p class="mt-1 text-sm text-slate-500">Mobile data SIMs used inside GPS devices</p>
    </div>
    <a href="{{ route('admin.sims.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Add SIM card</a>
</div>

<section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <form method="GET" class="flex gap-3 p-5">
        <input type="search" name="search" value="{{ $search }}" placeholder="SIM number or ICCID…" class="form-input max-w-xs">
        <button class="btn-secondary" type="submit"><i data-lucide="search" class="size-4"></i> Search</button>
    </form>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-sm">
            <thead>
                <tr class="table-head">
                    <th class="px-5 py-2.5 font-semibold">SIM number</th>
                    <th class="px-3 py-2.5 font-semibold">ICCID</th>
                    <th class="px-3 py-2.5 font-semibold">Provider / APN</th>
                    <th class="px-3 py-2.5 font-semibold">Status</th>
                    <th class="px-3 py-2.5 font-semibold">In device</th>
                    <th class="px-5 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($sims as $sim)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3 font-mono font-semibold">{{ $sim->phone_number }}</td>
                        <td class="px-3 py-3 font-mono text-xs text-slate-500">{{ $sim->iccid ?? '—' }}</td>
                        <td class="px-3 py-3"><div>{{ $sim->provider ?? '—' }}</div><div class="font-mono text-xs text-slate-500">{{ $sim->apn }}</div></td>
                        <td class="px-3 py-3"><span class="badge {{ $sim->status === 'active' ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">{{ ucfirst($sim->status) }}</span></td>
                        <td class="px-3 py-3">
                            @if ($sim->gpsDevice)
                                <a href="{{ route('admin.devices.show', $sim->gpsDevice->uid) }}" class="font-mono text-xs hover:text-brand-600">{{ $sim->gpsDevice->imei }}</a>
                                <div class="text-xs text-slate-500">{{ $sim->gpsDevice->company?->name ?? 'Stock' }}</div>
                            @else
                                <span class="text-xs text-slate-400">Unused</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right"><a href="{{ route('admin.sims.edit', $sim) }}" class="btn-secondary btn-sm">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No SIM cards yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $sims])
</section>
@endsection
