{{-- Company users: all alerts of their company, filterable by type, vehicle and date. --}}
@extends('layouts.app')

@section('title', 'Alerts')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">Alerts</h1>
        <p class="mt-1 text-sm text-slate-500">Geofence entries and exits, vehicles going offline, and subscription notices. Times are in {{ $tz }}.</p>
    </div>
    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('client.alerts.read-all') }}">
            @csrf
            <button type="submit" class="btn-secondary"><i data-lucide="check-check" class="size-4"></i> Mark all {{ $unreadCount }} as read</button>
        </form>
    @endif
</div>

<form method="GET" class="mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
    <div class="min-w-44">
        <label for="type" class="form-label">Type</label>
        <select id="type" name="type" class="form-input">
            <option value="">All types</option>
            @foreach ($types as $value => $label)
                <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="min-w-44">
        <label for="vehicle" class="form-label">Vehicle</label>
        <select id="vehicle" name="vehicle" class="form-input">
            <option value="">All vehicles</option>
            @foreach ($vehicles as $v)
                <option value="{{ $v->uid }}" @selected(($filters['vehicle'] ?? '') === $v->uid)>{{ $v->registration_no }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="from" class="form-label">From</label>
        <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="form-input">
    </div>
    <div>
        <label for="to" class="form-label">To</label>
        <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="form-input">
    </div>
    <label class="flex h-10 items-center gap-2 text-sm">
        <input type="checkbox" name="unread" value="1" class="size-4 rounded border-slate-300 text-brand-600" @checked($filters['unread'])> Unread only
    </label>
    <button type="submit" class="btn-primary"><i data-lucide="search" class="size-4"></i> Filter</button>
    @if (array_filter(\Illuminate\Support\Arr::except($filters, ['unread'])) || $filters['unread'])
        <a href="{{ route('client.alerts.index') }}" class="btn-secondary">Reset</a>
    @endif
</form>

<section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <ul class="divide-y divide-slate-100">
        @forelse ($alerts as $alert)
            <li class="flex items-start gap-4 px-5 py-4 {{ $alert->read_at ? '' : 'bg-brand-50/30' }}">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $alert->severityClasses() }}">
                    <i data-lucide="{{ $alert->type->icon() }}" class="size-5"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm {{ $alert->read_at ? 'font-medium text-slate-700' : 'font-semibold text-slate-900' }}">{{ $alert->title }}</span>
                        @if ($alert->source === 'simulated')
                            <span class="badge bg-amber-50 text-amber-800 ring-amber-600/25">Simulated</span>
                        @elseif ($alert->source === 'device')
                            <span class="badge bg-green-50 text-green-700 ring-green-600/20">Live GPS</span>
                        @endif
                        @unless ($alert->read_at)
                            <span class="size-2 rounded-full bg-brand-500" title="Unread"></span>
                        @endunless
                    </div>
                    @if ($alert->message)
                        <p class="mt-0.5 text-sm text-slate-600">{{ $alert->message }}</p>
                    @endif
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                        <span>{{ $alert->occurred_at->copy()->setTimezone($tz)->format('d M Y, H:i') }}</span>
                        <span>{{ $alert->type->label() }}</span>
                        @if ($alert->vehicle)
                            <span class="plate-label">{{ $alert->vehicle->registration_no }}</span>
                        @endif
                        @if (isset($alert->data['lat'], $alert->data['lng']))
                            <a class="font-medium text-brand-600 hover:underline" target="_blank" rel="noopener"
                               href="https://www.openstreetmap.org/?mlat={{ $alert->data['lat'] }}&mlon={{ $alert->data['lng'] }}#map=16/{{ $alert->data['lat'] }}/{{ $alert->data['lng'] }}">
                                {{ number_format((float) $alert->data['lat'], 5) }}, {{ number_format((float) $alert->data['lng'], 5) }}
                            </a>
                        @endif
                        @if ($alert->vehicle && in_array($alert->type->value, ['geofence_enter', 'geofence_exit'], true))
                            <a class="font-medium text-brand-600 hover:underline"
                               href="{{ route('client.playback', ['vehicle' => $alert->vehicle->uid, 'from' => $alert->occurred_at->copy()->setTimezone($tz)->subMinutes(10)->format('Y-m-d\TH:i'), 'to' => $alert->occurred_at->copy()->setTimezone($tz)->addMinutes(10)->format('Y-m-d\TH:i')]) }}">Replay</a>
                        @endif
                    </div>
                </div>
                @unless ($alert->read_at)
                    <form method="POST" action="{{ route('client.alerts.read', $alert->uid) }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="btn-secondary btn-sm" aria-label="Mark as read"><i data-lucide="check" class="size-3.5"></i></button>
                    </form>
                @endunless
            </li>
        @empty
            <li class="px-5 py-14 text-center text-sm text-slate-500">
                No alerts match. Alerts appear here when vehicles enter or leave a
                <a href="{{ route('client.geofences.index') }}" class="font-semibold text-brand-600">geofence</a> or stop sending data.
            </li>
        @endforelse
    </ul>
    @include('partials.pagination', ['paginator' => $alerts])
</section>
@endsection
