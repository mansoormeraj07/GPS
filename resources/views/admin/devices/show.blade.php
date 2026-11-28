{{-- Super Admin: one GPS device – token, set-up instructions, lending/installing, status, history. --}}
@extends('layouts.app')

@section('title', 'Device '.$device->imei)

@php
    $publicUrl = rtrim(config('trackpro.ingest.public_url'), '/');
    $shownToken = $token ?: '<DEVICE-TOKEN>';
    $route = $protocol['route'] ?? 'traccar';
@endphp

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <a href="{{ route('admin.devices') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← GPS devices</a>
        <h1 class="mt-2 flex flex-wrap items-center gap-3 text-2xl font-bold tracking-tight">
            <span class="font-mono">{{ $device->imei }}</span>
            <span class="badge {{ $device->status->badgeClasses() }}">{{ $device->status->label() }}</span>
            @include('partials.connection-badge', ['device' => $device])
            @if ($device->is_simulated)
                <span class="badge bg-amber-50 text-amber-800 ring-amber-600/25">Demo device</span>
            @endif
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            {{ $device->displayName() }} · protocol {{ $protocol['label'] ?? $device->protocol }} ·
            last data {{ $device->last_seen_at?->diffForHumans() ?? 'never' }}
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('admin.devices.token', $device->uid) }}" onsubmit="return confirm('Create a new token? The current token stops working immediately and the device must be re-configured.')">
            @csrf
            <button type="submit" class="btn-secondary"><i data-lucide="key-round" class="size-4"></i> New token</button>
        </form>
        @if (! in_array($device->status, [\App\Enums\DeviceStatus::Faulty, \App\Enums\DeviceStatus::Retired], true))
            <form method="POST" action="{{ route('admin.devices.status', $device->uid) }}" onsubmit="return confirm('Mark this device as faulty? It will be removed from its vehicle and company.')">
                @csrf
                <input type="hidden" name="status" value="faulty">
                <button type="submit" class="btn-danger"><i data-lucide="triangle-alert" class="size-4"></i> Mark faulty</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.devices.status', $device->uid) }}">
                @csrf
                <input type="hidden" name="status" value="in_stock">
                <button type="submit" class="btn-secondary">Back to stock</button>
            </form>
        @endif
    </div>
</div>

{{-- Secret token: only right after registration or regeneration --}}
@if ($token)
    <div class="mb-6 rounded-2xl border-2 border-amber-300 bg-amber-50 p-5" x-data="{ copied: false }">
        <div class="flex items-center gap-2 font-semibold text-amber-900"><i data-lucide="key-round" class="size-5"></i> Device secret token – copy it now</div>
        <p class="mt-1 text-sm text-amber-900/80">This token is shown only once. TrackPro stores only a scrambled (hashed) copy and cannot show it again. If you lose it, create a new one.</p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <code class="rounded-lg bg-white px-3 py-2 font-mono text-sm break-all ring-1 ring-amber-300">{{ $token }}</code>
            <button type="button" class="btn-secondary btn-sm" @click="navigator.clipboard.writeText('{{ $token }}'); copied = true">
                <i data-lucide="copy" class="size-3.5"></i> <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
            </button>
        </div>
    </div>
@endif

<div class="grid gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        {{-- Set-up instructions for this protocol --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 text-[15px] font-semibold"><i data-lucide="plug" class="size-4 text-brand-600"></i> How to connect this device</h2>
            <p class="mt-1 text-xs text-slate-500">Route: <strong>{{ ['direct' => 'Direct HTTP to TrackPro', 'traccar' => 'Via Traccar gateway (TCP/UDP)', 'internal' => 'Demo simulator'][$route] ?? $route }}</strong> · Examples: {{ $protocol['examples'] ?? '' }}</p>

            <div class="mt-4 space-y-3 text-sm text-slate-700">
                @if ($route === 'internal')
                    <p>This is a demo device. It "drives" when the simulator runs:</p>
                    <pre class="overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">php artisan trackpro:simulate          (one position each)
php artisan trackpro:simulate --loop   (every 10 seconds, Ctrl+C to stop)</pre>
                    <p class="text-xs text-slate-500">It must be lent to a company and installed in a vehicle to send positions. All its data is stored as <em>simulated</em>.</p>
                @elseif ($device->protocol === 'osmand')
                    <ol class="list-decimal space-y-2 pl-5">
                        <li>Install <strong>Traccar Client</strong> (free) on the phone or configure the HTTP tracker.</li>
                        <li>Device identifier: <code class="rounded bg-slate-100 px-1.5 font-mono">{{ $device->imei }}</code></li>
                        <li>Server URL:
                            <code class="mt-1 block overflow-x-auto rounded bg-slate-100 px-2 py-1.5 font-mono text-xs">{{ $publicUrl }}/api/ingest/v1/osmand/{{ $shownToken }}</code></li>
                        <li>Frequency: 30 seconds · Accuracy: high · Start the service.</li>
                    </ol>
                @elseif ($device->protocol === 'trackpro_json')
                    <p>Send HTTPS POST requests with the device token:</p>
                    <pre class="overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">POST {{ $publicUrl }}/api/ingest/v1/positions
Authorization: Bearer {{ $shownToken }}
Content-Type: application/json

{"imei":"{{ $device->imei }}","recorded_at":"2026-10-30T11:15:03Z",
 "latitude":25.18512,"longitude":55.27411,"speed_kmh":64,"heading":270,"ignition":true}</pre>
                @else
                    <ol class="list-decimal space-y-2 pl-5">
                        <li><strong>Traccar gateway</strong> (one-time, for all devices): a Traccar server on a VPS forwarding to TrackPro. See README-PHASE4 → "Real devices via Traccar".</li>
                        <li><strong>In Traccar</strong>, add a device with Identifier <code class="rounded bg-slate-100 px-1.5 font-mono">{{ $device->imei }}</code>.</li>
                        <li><strong>Configure the tracker</strong> (by SMS or the manufacturer's tool):
                            server <code class="rounded bg-slate-100 px-1.5 font-mono">{{ config('trackpro.ingest.traccar_host') }}</code>,
                            port <code class="rounded bg-slate-100 px-1.5 font-mono">{{ $protocol['traccar_port'] ?? '?' }}</code> ({{ strtoupper($protocol['transport'] ?? 'tcp') }}),
                            APN <code class="rounded bg-slate-100 px-1.5 font-mono">{{ $device->simCard?->apn ?? 'from the SIM provider' }}</code>.</li>
                        <li>Check the port for your exact model on <a href="https://www.traccar.org/devices/" target="_blank" rel="noopener" class="font-medium text-brand-600">traccar.org/devices</a>.</li>
                    </ol>
                    <p class="text-xs text-slate-500">This device's own token is not used on this route: the Traccar gateway signs in with its gateway token.</p>
                @endif
            </div>
        </section>

        {{-- Edit details --}}
        <form method="POST" action="{{ route('admin.devices.update', $device->uid) }}" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm" novalidate>
            @csrf
            @method('PUT')
            <h2 class="mb-5 text-[15px] font-semibold">Device details</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="imei" class="form-label">IMEI</label>
                    <input id="imei" name="imei" value="{{ old('imei', $device->imei) }}" class="form-input font-mono">
                    @error('imei') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="device_model_id" class="form-label">Brand and model</label>
                    <select id="device_model_id" name="device_model_id" class="form-input">
                        @foreach ($models as $model)
                            <option value="{{ $model->id }}" @selected((int) old('device_model_id', $device->device_model_id) === $model->id)>{{ $model->fullName() }} ({{ $model->protocol }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sim_card_id" class="form-label">SIM card</label>
                    <select id="sim_card_id" name="sim_card_id" class="form-input">
                        <option value="">No SIM</option>
                        @foreach ($sims as $sim)
                            <option value="{{ $sim->id }}" @selected((int) old('sim_card_id', $device->sim_card_id) === $sim->id)>{{ $sim->phone_number }} {{ $sim->provider ? '· '.$sim->provider : '' }}</option>
                        @endforeach
                    </select>
                    @error('sim_card_id') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="firmware" class="form-label">Firmware</label>
                    <input id="firmware" name="firmware" value="{{ old('firmware', $device->firmware) }}" class="form-input">
                </div>
                <div class="sm:col-span-2">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea id="notes" name="notes" rows="2" class="form-input h-auto py-2">{{ old('notes', $device->notes) }}</textarea>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
                    <input type="hidden" name="is_simulated" value="0">
                    <input type="checkbox" name="is_simulated" value="1" @checked(old('is_simulated', $device->is_simulated)) class="size-4 rounded border-slate-300 text-brand-600">
                    Demo device (simulated data)
                </label>
            </div>
            <button type="submit" class="btn-primary mt-6">Save details</button>
        </form>

        {{-- Recent data --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <h2 class="px-5 pt-5 pb-3 text-[15px] font-semibold">Last positions received</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="table-head"><th class="px-5 py-2 font-semibold">Recorded (UTC)</th><th class="px-3 py-2 font-semibold">Position</th><th class="px-3 py-2 text-right font-semibold">Speed</th><th class="px-5 py-2 font-semibold">Source</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($lastPositions as $p)
                            <tr>
                                <td class="px-5 py-2.5 font-mono text-xs">{{ $p->recorded_at }}</td>
                                <td class="px-3 py-2.5 font-mono text-xs">{{ number_format($p->latitude, 5) }}, {{ number_format($p->longitude, 5) }}</td>
                                <td class="px-3 py-2.5 text-right">{{ round($p->speed_kmh) }} km/h</td>
                                <td class="px-5 py-2.5"><span class="badge {{ $p->source === 'simulated' ? 'bg-amber-50 text-amber-800 ring-amber-600/25' : 'bg-green-50 text-green-700 ring-green-600/20' }}">{{ $p->source }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-6 text-center text-slate-500">No positions stored yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($rejections->isNotEmpty())
                <div class="border-t border-slate-100 px-5 py-4">
                    <h3 class="mb-2 text-xs font-semibold text-red-700">Refused messages (last 7 days)</h3>
                    <ul class="space-y-1 text-xs text-slate-600">
                        @foreach ($rejections as $r)
                            <li><span class="font-mono">{{ $r->received_at }}</span> · <strong>{{ str_replace('_', ' ', $r->reason) }}</strong></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    </div>

    <div class="space-y-6">
        {{-- Who has the device --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="text-[15px] font-semibold">Assignment</h2>

            @if ($device->company_id === null)
                <p class="mt-2 text-sm text-slate-500">In platform stock. Lend it to a company:</p>
                <form method="POST" action="{{ route('admin.devices.lend', $device->uid) }}" class="mt-3 space-y-3">
                    @csrf
                    <select name="company" class="form-input" required aria-label="Company">
                        <option value="">Choose company…</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->uid }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                    @error('company') <p class="form-error">{{ $message }}</p> @enderror
                    <button type="submit" class="btn-primary w-full" @disabled(in_array($device->status, [\App\Enums\DeviceStatus::Faulty, \App\Enums\DeviceStatus::Retired], true))>Lend to company</button>
                </form>
            @else
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Company</dt><dd class="font-semibold"><a href="{{ route('admin.companies.edit', $device->company) }}" class="hover:text-brand-600">{{ $device->company->name }}</a></dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Vehicle</dt><dd class="font-semibold">{{ $device->vehicle?->registration_no ?? 'Not installed' }}</dd></div>
                </dl>

                @if ($device->vehicle_id)
                    <form method="POST" action="{{ route('admin.devices.uninstall', $device->uid) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="btn-secondary w-full"><i data-lucide="unplug" class="size-4"></i> Remove from vehicle</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('admin.devices.install', $device->uid) }}" class="mt-4 space-y-3">
                    @csrf
                    <label for="vehicle" class="form-label">{{ $device->vehicle_id ? 'Move to another vehicle' : 'Install in vehicle' }}</label>
                    <select id="vehicle" name="vehicle" class="form-input" required>
                        <option value="">Choose vehicle…</option>
                        @foreach ($vehicles as $v)
                            @if ($v->id !== $device->vehicle_id)
                                <option value="{{ $v->uid }}">{{ $v->registration_no }} {{ $v->name ? '· '.$v->name : '' }}</option>
                            @endif
                        @endforeach
                    </select>
                    @error('device') <p class="form-error">{{ $message }}</p> @enderror
                    <button type="submit" class="btn-primary w-full"><i data-lucide="plug" class="size-4"></i> Install</button>
                </form>

                <form method="POST" action="{{ route('admin.devices.return', $device->uid) }}" class="mt-4" onsubmit="return confirm('Take this device back from the company?')">
                    @csrf
                    <button type="submit" class="btn-danger w-full">Return to platform stock</button>
                </form>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="text-[15px] font-semibold">SIM card</h2>
            @if ($device->simCard)
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Number</dt><dd class="font-mono">{{ $device->simCard->phone_number }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Provider</dt><dd>{{ $device->simCard->provider ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">APN</dt><dd class="font-mono">{{ $device->simCard->apn ?? '—' }}</dd></div>
                </dl>
                <a href="{{ route('admin.sims.edit', $device->simCard) }}" class="mt-3 inline-block text-xs font-semibold text-brand-600">Edit SIM →</a>
            @else
                <p class="mt-2 text-sm text-slate-500">No SIM card linked. Choose one under Device details.</p>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <h2 class="px-5 pt-5 pb-3 text-[15px] font-semibold">History</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($history as $h)
                    <li class="px-5 py-3">
                        <div class="font-medium">{{ $h->note ?? 'Assigned' }}</div>
                        <div class="text-xs text-slate-500">{{ $h->company?->name }}{{ $h->vehicle ? ' · '.$h->vehicle->registration_no : '' }}</div>
                        <div class="text-[11px] text-slate-400">{{ $h->assigned_at?->format('d M Y H:i') }} → {{ $h->unassigned_at?->format('d M Y H:i') ?? 'now' }}{{ $h->assignedBy ? ' · by '.$h->assignedBy->name : '' }}</div>
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-slate-500">Never lent.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
