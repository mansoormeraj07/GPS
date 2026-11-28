{{-- Company users: replay a vehicle's route on the map. Times in the company's time zone. --}}
@extends('layouts.app')

@section('title', 'Route playback')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold tracking-tight">Route playback</h1>
    <p class="mt-1 text-sm text-slate-500">Replay where a vehicle drove. Up to 48 hours at a time. Times are in {{ $tz }}.</p>
</div>

<form method="GET" class="mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
    <div class="min-w-56 flex-1">
        <label for="vehicle" class="form-label">Vehicle</label>
        <select id="vehicle" name="vehicle" class="form-input" required>
            <option value="">Choose a vehicle…</option>
            @foreach ($vehicles as $v)
                <option value="{{ $v->uid }}" @selected($vehicle?->id === $v->id)>{{ $v->registration_no }}{{ $v->name ? ' · '.$v->name : '' }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="from" class="form-label">From</label>
        <input id="from" name="from" type="datetime-local" value="{{ $from->format('Y-m-d\TH:i') }}" class="form-input">
    </div>
    <div>
        <label for="to" class="form-label">To</label>
        <input id="to" name="to" type="datetime-local" value="{{ $to->format('Y-m-d\TH:i') }}" class="form-input">
    </div>
    <button type="submit" class="btn-primary"><i data-lucide="route" class="size-4"></i> Load route</button>
</form>

<div id="playback" data-url="{{ $trackUrl }}" data-tz="{{ $tz }}" class="space-y-4">
    <div data-sim-notice hidden class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-900">
        <i data-lucide="flask-conical" class="mt-0.5 size-4 shrink-0"></i><strong data-sim-text></strong>
    </div>
    <div data-truncated hidden class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-900">Only the first 20,000 points are shown. Choose a shorter period.</div>

    <div class="grid gap-4 xl:grid-cols-[1fr_320px]">
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div data-map class="h-[460px] bg-slate-100 sm:h-[540px]"></div>
            <div class="space-y-3 border-t border-slate-100 p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" data-play disabled class="btn-primary w-24">Play</button>
                    <label class="flex items-center gap-2 text-sm text-slate-600">Speed
                        <select data-speed class="form-input h-9 w-auto">
                            <option value="10">10×</option>
                            <option value="30" selected>30×</option>
                            <option value="60">60×</option>
                            <option value="120">120×</option>
                            <option value="300">300×</option>
                        </select>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" data-follow checked class="size-4 rounded border-slate-300 text-brand-600"> Follow vehicle
                    </label>
                </div>
                <input type="range" data-slider disabled class="w-full accent-brand-600" aria-label="Playback position">
                <div data-status class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
                    {{ $vehicle ? 'Loading…' : 'Choose a vehicle and a period, then press "Load route".' }}
                </div>
            </div>
        </section>

        <section class="h-fit rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <h2 class="px-4 pt-4 pb-2 text-[15px] font-semibold">Trips in this period</h2>
            <ul data-trips class="thin-scroll max-h-[560px] divide-y divide-slate-100 overflow-y-auto">
                <li class="px-4 py-6 text-center text-sm text-slate-500">{{ $vehicle ? 'Loading…' : '—' }}</li>
            </ul>
        </section>
    </div>
</div>
@endsection
