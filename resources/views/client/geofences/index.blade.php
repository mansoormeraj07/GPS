{{-- Company users: their geofences (areas) on a map and in a list. --}}
@extends('layouts.app')

@section('title', 'Geofences')

@section('content')
@php $canEdit = auth()->user()->can('create', \App\Models\Geofence::class); @endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">Geofences</h1>
        <p class="mt-1 text-sm text-slate-500">Areas on the map. You get an alert when any of your vehicles enters or leaves an active area.</p>
    </div>
    @if ($canEdit)
        <a href="{{ route('client.geofences.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> New geofence</a>
    @endif
</div>

<div class="grid gap-6 xl:grid-cols-5">
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm xl:col-span-3">
        <div id="geofence-map" data-shapes="{{ json_encode($mapShapes) }}" class="h-[460px] w-full bg-slate-100 xl:h-[560px]"></div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm xl:col-span-2">
        <header class="flex items-center justify-between px-5 pt-5 pb-3">
            <h2 class="text-[15px] font-semibold">{{ $geofences->count() }} {{ $geofences->count() === 1 ? 'geofence' : 'geofences' }}</h2>
            <a href="{{ route('client.alerts.index', ['type' => 'geofence_enter']) }}" class="text-xs font-semibold text-brand-600">Geofence alerts →</a>
        </header>
        <ul class="divide-y divide-slate-100">
            @forelse ($geofences as $g)
                <li class="flex items-center gap-3 px-5 py-3.5">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl" style="background-color: {{ $g->color }}1a; color: {{ $g->color }}">
                        <i data-lucide="{{ $g->type === 'circle' ? 'circle' : 'hexagon' }}" class="size-4.5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="truncate text-sm font-semibold">{{ $g->name }}</span>
                            @unless ($g->is_active)
                                <span class="badge bg-slate-100 text-slate-600 ring-slate-500/20">Off</span>
                            @endunless
                        </div>
                        <div class="text-xs text-slate-500">
                            {{ $g->sizeLabel() }} ·
                            {{ $inside[$g->id] ?? 0 }} inside now ·
                            {{ $alerts24h[$g->id] ?? 0 }} alerts in 24 h
                        </div>
                        <div class="mt-0.5 text-[11px] text-slate-400">
                            Alerts on {{ collect([$g->alert_on_enter ? 'entry' : null, $g->alert_on_exit ? 'exit' : null])->filter()->join(' and ') ?: 'nothing (alerts off)' }}
                        </div>
                    </div>
                    <div class="flex shrink-0 gap-1.5">
                        <button type="button" class="btn-secondary btn-sm" data-zoom-geofence="{{ $g->uid }}" title="Show on map" aria-label="Show {{ $g->name }} on map">
                            <i data-lucide="map-pin" class="size-3.5"></i>
                        </button>
                        @can('update', $g)
                            <a href="{{ route('client.geofences.edit', $g->uid) }}" class="btn-secondary btn-sm" aria-label="Edit {{ $g->name }}"><i data-lucide="pencil" class="size-3.5"></i></a>
                        @endcan
                    </div>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-slate-500">
                    No geofences yet.
                    @if ($canEdit)
                        <a href="{{ route('client.geofences.create') }}" class="font-semibold text-brand-600">Draw the first one</a>, for example around your depot or a customer site.
                    @endif
                </li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
