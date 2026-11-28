{{-- Super Admin: register a new GPS device. --}}
@extends('layouts.app')

@section('title', 'Register GPS device')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.devices') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← GPS devices</a>
    <h1 class="mt-2 text-2xl font-bold tracking-tight">Register a GPS device</h1>
    <p class="mt-1 text-sm text-slate-500">After saving you get the device's secret token and the set-up instructions for its protocol.</p>
</div>

<div class="grid max-w-6xl gap-6 lg:grid-cols-5">
    <form method="POST" action="{{ route('admin.devices.store') }}" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-3" novalidate>
        @csrf
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="imei" class="form-label">IMEI number *</label>
                <input id="imei" name="imei" value="{{ old('imei') }}" required inputmode="numeric" maxlength="24" class="form-input font-mono" placeholder="e.g. 860123456789012" @error('imei') aria-invalid="true" @enderror>
                <p class="form-hint">Printed on the tracker's label or box (usually 15 digits). For the Traccar Client phone app, use the "Device identifier" shown in the app.</p>
                @error('imei') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="device_model_id" class="form-label">Brand and model *</label>
                <select id="device_model_id" name="device_model_id" class="form-input" @error('device_model_id') aria-invalid="true" @enderror>
                    <option value="">Choose…</option>
                    @foreach ($models as $model)
                        <option value="{{ $model->id }}" @selected((string) old('device_model_id') === (string) $model->id)>
                            {{ $model->fullName() }} — {{ $protocols[$model->protocol]['label'] ?? $model->protocol }}
                        </option>
                    @endforeach
                </select>
                <p class="form-hint">Not in the list? <a href="{{ route('admin.device-models') }}" class="font-medium text-brand-600">Add the model first</a>.</p>
                @error('device_model_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sim_card_id" class="form-label">SIM card</label>
                <select id="sim_card_id" name="sim_card_id" class="form-input">
                    <option value="">No SIM yet</option>
                    @foreach ($sims as $sim)
                        <option value="{{ $sim->id }}" @selected((string) old('sim_card_id') === (string) $sim->id)>{{ $sim->phone_number }} {{ $sim->provider ? '· '.$sim->provider : '' }}</option>
                    @endforeach
                </select>
                <p class="form-hint">Only unused SIMs are listed. <a href="{{ route('admin.sims.create') }}" class="font-medium text-brand-600">Add a SIM</a></p>
                @error('sim_card_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="company" class="form-label">Lend to company (optional)</label>
                <select id="company" name="company" class="form-input">
                    <option value="">Keep in stock</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->uid }}" @selected(old('company') === $company->uid)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="firmware" class="form-label">Firmware version</label>
                <input id="firmware" name="firmware" value="{{ old('firmware') }}" class="form-input">
            </div>

            <div>
                <label for="device_password" class="form-label">Device SMS password</label>
                <input id="device_password" name="device_password" type="password" autocomplete="off" class="form-input">
                <p class="form-hint">Optional. Stored encrypted.</p>
            </div>

            <div class="sm:col-span-2">
                <label for="notes" class="form-label">Notes</label>
                <textarea id="notes" name="notes" rows="2" class="form-input h-auto py-2">{{ old('notes') }}</textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
                <input type="hidden" name="is_simulated" value="0">
                <input type="checkbox" name="is_simulated" value="1" @checked(old('is_simulated')) class="size-4 rounded border-slate-300 text-brand-600">
                Demo device (moved by the simulator, data marked "simulated")
            </label>
        </div>

        <div class="mt-6 flex gap-3">
            <button type="submit" class="btn-primary"><i data-lucide="cpu" class="size-4"></i> Register device</button>
            <a href="{{ route('admin.devices') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>

    <aside class="rounded-2xl border border-brand-100 bg-brand-50/60 p-6 text-sm text-slate-700 lg:col-span-2">
        <h2 class="flex items-center gap-2 font-semibold text-slate-900"><i data-lucide="info" class="size-4 text-brand-600"></i> How data reaches TrackPro</h2>
        <ul class="mt-3 space-y-3">
            <li><strong>Direct (HTTP)</strong> – the device or phone app sends straight to TrackPro. Works on your cPanel hosting.</li>
            <li><strong>Via Traccar</strong> – most hardware trackers need a TCP/UDP port. They connect to a Traccar server on a small VPS, which translates their protocol and forwards each position to TrackPro.</li>
            <li><strong>Demo</strong> – simulated devices move inside TrackPro; their data is always marked "simulated".</li>
        </ul>
        <p class="mt-4 text-xs text-slate-500">The protocol comes from the device model. You never choose the company in the device's message: TrackPro always uses the company the device is lent to.</p>
    </aside>
</div>
@endsection
