{{-- Super Admin: all GPS devices (stock and lent). --}}
@extends('layouts.app')

@section('title', 'GPS Devices')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Super Admin · Hardware</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">GPS devices</h1>
        <p class="mt-1 text-sm text-slate-500">Every tracker the platform owns: in stock, lent to companies, or installed in vehicles</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.device-models') }}" class="btn-secondary"><i data-lucide="layers" class="size-4"></i> Device models</a>
        <a href="{{ route('admin.devices.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Register device</a>
    </div>
</div>

<div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
    @foreach (\App\Enums\DeviceStatus::cases() as $case)
        <a href="{{ route('admin.devices', ['status' => $case->value]) }}" class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm hover:border-brand-500">
            <div class="text-xs font-medium text-slate-500">{{ $case->label() }}</div>
            <div class="mt-1 text-2xl font-bold">{{ $counts[$case->value] ?? 0 }}</div>
        </a>
    @endforeach
</div>

<section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <form method="GET" class="flex flex-wrap gap-3 p-5">
        <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="IMEI or SIM number…" class="form-input max-w-xs">
        <select name="company" class="form-input w-auto" aria-label="Company">
            <option value="">All companies</option>
            <option value="stock" @selected($filters['companyUid'] === 'stock')>In stock (no company)</option>
            @foreach ($companies as $company)
                <option value="{{ $company->uid }}" @selected($filters['companyUid'] === $company->uid)>{{ $company->name }}</option>
            @endforeach
        </select>
        <select name="status" class="form-input w-auto" aria-label="Status">
            <option value="">Any status</option>
            @foreach (\App\Enums\DeviceStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected($filters['status'] === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
        <select name="connection" class="form-input w-auto" aria-label="Connection">
            <option value="">Any connection</option>
            @foreach (\App\Enums\ConnectionStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected($filters['connection'] === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
        <button class="btn-secondary" type="submit"><i data-lucide="search" class="size-4"></i> Filter</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] text-sm">
            <thead>
                <tr class="table-head">
                    <th class="px-5 py-2.5 font-semibold">IMEI</th>
                    <th class="px-3 py-2.5 font-semibold">Model / protocol</th>
                    <th class="px-3 py-2.5 font-semibold">SIM</th>
                    <th class="px-3 py-2.5 font-semibold">Status</th>
                    <th class="px-3 py-2.5 font-semibold">Company / vehicle</th>
                    <th class="px-5 py-2.5 font-semibold">Connection</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($devices as $device)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.devices.show', $device->uid) }}" class="font-mono font-semibold text-slate-900 hover:text-brand-600">{{ $device->imei }}</a>
                            @if ($device->is_simulated)
                                <span class="ml-1 badge bg-amber-50 text-amber-800 ring-amber-600/25">Demo</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <div>{{ $device->displayName() }}</div>
                            <div class="text-xs text-slate-500">{{ $device->protocol }}</div>
                        </td>
                        <td class="px-3 py-3 font-mono text-xs">{{ $device->simCard?->phone_number ?? '—' }}</td>
                        <td class="px-3 py-3"><span class="badge {{ $device->status->badgeClasses() }}">{{ $device->status->label() }}</span></td>
                        <td class="px-3 py-3">
                            <div>{{ $device->company?->name ?? 'Platform stock' }}</div>
                            <div class="text-xs text-slate-500">{{ $device->vehicle?->registration_no ?? '' }}</div>
                        </td>
                        <td class="px-5 py-3">
                            @include('partials.connection-badge', ['device' => $device])
                            <div class="mt-0.5 text-[11px] text-slate-400">{{ $device->last_seen_at?->diffForHumans() ?? '' }}</div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No devices found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $devices])
</section>
@endsection
