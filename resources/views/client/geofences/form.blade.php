{{-- Company users (Admin / Operator): draw or edit one geofence. Map behaviour: resources/js/geofences.js --}}
@extends('layouts.app')

@section('title', $geofence->exists ? 'Edit geofence' : 'New geofence')

@section('content')
@php
    $type = old('type', $geofence->type ?? 'circle');
    $polygonValue = old('polygon', $geofence->polygon ? json_encode($geofence->polygon) : '');
    if (is_array($polygonValue)) { $polygonValue = json_encode($polygonValue); }
@endphp

<div class="mb-6">
    <a href="{{ route('client.geofences.index') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← Geofences</a>
    <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $geofence->exists ? 'Edit geofence: '.$geofence->name : 'New geofence' }}</h1>
</div>

<form method="POST" action="{{ $geofence->exists ? route('client.geofences.update', $geofence->uid) : route('client.geofences.store') }}" novalidate>
    @csrf
    @if ($geofence->exists) @method('PUT') @endif

    <div id="geofence-editor" class="grid gap-6 xl:grid-cols-5" data-others="{{ json_encode($others) }}">
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm xl:col-span-3">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-4 py-3">
                <div class="inline-flex rounded-lg bg-slate-100 p-1 text-sm font-medium" role="radiogroup" aria-label="Shape">
                    <label class="cursor-pointer rounded-md px-3 py-1.5 has-checked:bg-white has-checked:text-brand-700 has-checked:shadow-sm">
                        <input type="radio" name="type" value="circle" class="sr-only" @checked($type === 'circle')> <i data-lucide="circle" class="mr-1 inline size-3.5"></i>Circle
                    </label>
                    <label class="cursor-pointer rounded-md px-3 py-1.5 has-checked:bg-white has-checked:text-brand-700 has-checked:shadow-sm">
                        <input type="radio" name="type" value="polygon" class="sr-only" @checked($type === 'polygon')> <i data-lucide="hexagon" class="mr-1 inline size-3.5"></i>Polygon
                    </label>
                </div>
                <p data-help class="flex-1 text-xs text-slate-500">Click on the map.</p>
                <div class="flex gap-1.5" data-for="polygon" @if ($type !== 'polygon') hidden @endif>
                    <button type="button" class="btn-secondary btn-sm" data-undo><i data-lucide="undo-2" class="size-3.5"></i> Undo</button>
                </div>
                <button type="button" class="btn-secondary btn-sm" data-clear><i data-lucide="rotate-ccw" class="size-3.5"></i> Clear</button>
            </div>
            <div data-map class="h-[460px] w-full bg-slate-100 xl:h-[560px]"></div>
            @error('polygon') <p class="form-error px-4 py-2">{{ $message }}</p> @enderror
            @error('center_lat') <p class="form-error px-4 py-2">{{ $message }}</p> @enderror
        </section>

        <section class="h-fit rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm xl:col-span-2">
            <input type="hidden" name="center_lat" value="{{ old('center_lat', $geofence->center_lat) }}">
            <input type="hidden" name="center_lng" value="{{ old('center_lng', $geofence->center_lng) }}">
            <input type="hidden" name="polygon" value="{{ $polygonValue }}">

            <div class="space-y-5">
                <div>
                    <label for="name" class="form-label">Name *</label>
                    <input id="name" name="name" value="{{ old('name', $geofence->name) }}" required maxlength="120" class="form-input" placeholder="e.g. Main depot, Jebel Ali warehouse">
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div data-for="circle" @if ($type !== 'circle') hidden @endif>
                    <label for="radius_m" class="form-label">Radius (metres) *</label>
                    <div class="flex items-center gap-3">
                        <input type="range" min="50" max="10000" step="50" value="{{ min(10000, (int) old('radius_m', $geofence->radius_m ?? 500)) }}" data-radius-slider class="flex-1 accent-brand-600" aria-label="Radius slider">
                        <input id="radius_m" name="radius_m" type="number" min="30" max="100000" value="{{ old('radius_m', $geofence->radius_m ?? 500) }}" class="form-input w-28">
                    </div>
                    @error('radius_m') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div data-for="polygon" @if ($type !== 'polygon') hidden @endif>
                    <div class="form-label">Corners</div>
                    <p class="text-sm text-slate-600"><span data-points class="font-semibold">0</span> placed (at least 3, at most 200)</p>
                </div>

                <div>
                    <label for="color" class="form-label">Colour on the map</label>
                    <input id="color" name="color" type="color" value="{{ old('color', $geofence->color ?? '#2f7bff') }}" class="h-10 w-20 cursor-pointer rounded-lg border border-slate-200 bg-white p-1">
                    @error('color') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <fieldset class="space-y-3">
                    <legend class="form-label">Alerts</legend>
                    <label class="flex items-center gap-3 text-sm">
                        <input type="checkbox" name="alert_on_enter" value="1" class="size-4 rounded border-slate-300 text-brand-600" @checked(old('alert_on_enter', $geofence->alert_on_enter))>
                        <span>Alert when a vehicle <strong>enters</strong></span>
                    </label>
                    <label class="flex items-center gap-3 text-sm">
                        <input type="checkbox" name="alert_on_exit" value="1" class="size-4 rounded border-slate-300 text-brand-600" @checked(old('alert_on_exit', $geofence->alert_on_exit))>
                        <span>Alert when a vehicle <strong>leaves</strong></span>
                    </label>
                    <label class="flex items-center gap-3 text-sm">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="size-4 rounded border-slate-300 text-brand-600" @checked(old('is_active', $geofence->is_active))>
                        <span>Geofence is <strong>active</strong></span>
                    </label>
                </fieldset>

                <p class="rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                    Applies to all vehicles of your company. Entry and exit are checked with every new GPS position.
                    Positions from demo devices create alerts marked <strong>Simulated</strong>.
                </p>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <button type="submit" class="btn-primary"><i data-lucide="circle-check" class="size-4"></i> Save geofence</button>
                <a href="{{ route('client.geofences.index') }}" class="btn-secondary">Cancel</a>
            </div>
        </section>
    </div>
</form>

@if ($geofence->exists)
    @can('delete', $geofence)
        <form method="POST" action="{{ route('client.geofences.destroy', $geofence->uid) }}" class="mt-6"
              onsubmit="return confirm(@js('Delete the geofence '.$geofence->name.'? Its past alerts are kept.'))">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-danger btn-sm"><i data-lucide="trash-2" class="size-3.5"></i> Delete geofence</button>
        </form>
    @endcan
@endif
@endsection
