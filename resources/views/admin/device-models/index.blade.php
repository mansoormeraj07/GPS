{{-- Super Admin: catalogue of supported tracker models and the protocols they speak. --}}
@extends('layouts.app')

@section('title', 'Device models')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.devices') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← GPS devices</a>
    <h1 class="mt-2 text-2xl font-bold tracking-tight">Device models and protocols</h1>
    <p class="mt-1 text-sm text-slate-500">Each brand speaks its own protocol. The protocol decides how its data reaches TrackPro.</p>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm xl:col-span-2">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead>
                    <tr class="table-head">
                        <th class="px-5 py-2.5 font-semibold">Brand and model</th>
                        <th class="px-3 py-2.5 font-semibold">Protocol</th>
                        <th class="px-3 py-2.5 font-semibold">Route to TrackPro</th>
                        <th class="px-5 py-2.5 text-right font-semibold">Devices</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($models as $model)
                        @php $p = $protocols[$model->protocol] ?? null; @endphp
                        <tr>
                            <td class="px-5 py-3 font-semibold">{{ $model->fullName() }}</td>
                            <td class="px-3 py-3">{{ $p['label'] ?? $model->protocol }}</td>
                            <td class="px-3 py-3 text-xs">
                                @if (($p['route'] ?? '') === 'direct')
                                    <span class="badge bg-green-50 text-green-700 ring-green-600/20">Direct HTTP</span>
                                @elseif (($p['route'] ?? '') === 'traccar')
                                    <span class="badge bg-brand-50 text-brand-700 ring-brand-600/20">Traccar · {{ strtoupper($p['transport']) }} {{ $p['traccar_port'] }}</span>
                                @elseif (($p['route'] ?? '') === 'internal')
                                    <span class="badge bg-amber-50 text-amber-800 ring-amber-600/25">Demo</span>
                                @else
                                    <span class="text-slate-400">Unknown</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums">{{ $model->devices_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">No models yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <form method="POST" action="{{ route('admin.device-models.store') }}" class="h-fit rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm" novalidate>
        @csrf
        <h2 class="mb-5 text-[15px] font-semibold">Add a model</h2>
        <div class="space-y-4">
            <div>
                <label for="brand" class="form-label">Brand *</label>
                <input id="brand" name="brand" value="{{ old('brand') }}" class="form-input" placeholder="e.g. Teltonika">
                @error('brand') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="model" class="form-label">Model *</label>
                <input id="model" name="model" value="{{ old('model') }}" class="form-input" placeholder="e.g. FMB140">
                @error('model') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="protocol" class="form-label">Protocol *</label>
                <select id="protocol" name="protocol" class="form-input">
                    @foreach ($protocols as $key => $p)
                        <option value="{{ $key }}" @selected(old('protocol') === $key)>{{ $p['label'] }}</option>
                    @endforeach
                </select>
                <p class="form-hint">Check the manufacturer's manual or traccar.org/devices. A new protocol is added in config/gps_protocols.php.</p>
                @error('protocol') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn-primary w-full">Add model</button>
        </div>
    </form>
</div>
@endsection
