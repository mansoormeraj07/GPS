{{--
    Live tracking map + vehicle list. Shared by company users (client.tracking.live) and the Super Admin (admin.tracking.live).
    Variables: $dataUrl, $refreshSeconds, $isAdmin, $companies (Super Admin only)
--}}
<div id="live-tracking"
     data-url="{{ $dataUrl }}"
     data-refresh="{{ $refreshSeconds }}"
     data-admin="{{ $isAdmin ? '1' : '0' }}"
     data-trips-url="{{ $isAdmin ? '' : route('client.trips') }}"
     data-playback-url="{{ $isAdmin ? '' : route('client.playback') }}"
     class="flex flex-col gap-4">

    {{-- Header --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">{{ $isAdmin ? 'Super Admin · all companies' : auth()->user()->company?->name }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">Live tracking</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($isAdmin)
                <select data-company class="form-input w-auto" aria-label="Company">
                    <option value="">All companies</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->uid }}">{{ $company->name }}</option>
                    @endforeach
                </select>
            @endif
            <span class="flex items-center gap-2 rounded-full bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm ring-1 ring-slate-200">
                <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-green-500 opacity-60"></span><span class="relative inline-flex size-2 rounded-full bg-green-500"></span></span>
                <span data-updated>Loading…</span> · every {{ $refreshSeconds }} s
            </span>
            <button type="button" data-refresh-now class="btn-secondary btn-sm"><i data-lucide="refresh-cw" class="size-3.5"></i> Refresh</button>
            <button type="button" data-fit class="btn-secondary btn-sm"><i data-lucide="maximize-2" class="size-3.5"></i> Show all</button>
        </div>
    </div>

    {{-- Simulated-data notice: shown whenever any vehicle's newest point is simulated --}}
    <div data-sim-notice hidden class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-900">
        <i data-lucide="flask-conical" class="mt-0.5 size-4 shrink-0"></i>
        <span><strong><span data-sim-count>0</span> vehicle(s) show SIMULATED demo data</strong>, not real GPS. They are marked "Simulated" and drawn with a dashed ring.</span>
    </div>

    <div data-error hidden class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-800"><span data-error-text></span></div>

    <div class="grid h-[calc(100vh-15rem)] min-h-[560px] grid-cols-1 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:grid-cols-[340px_1fr]">
        {{-- Vehicle list --}}
        <aside class="flex min-h-0 flex-col border-b border-slate-200 lg:border-r lg:border-b-0">
            <div class="space-y-3 border-b border-slate-100 p-4">
                <label class="relative block">
                    <span class="sr-only">Search vehicles</span>
                    <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" data-search placeholder="Plate, driver{{ $isAdmin ? ', company' : '' }} or IMEI…" class="form-input pl-9">
                </label>
                <div class="flex flex-wrap gap-1.5 text-xs font-semibold" role="group" aria-label="Filter by status">
                    @foreach (['all' => ['All', null], 'moving' => ['Moving', 'bg-moving'], 'idle' => ['Idle', 'bg-idle'], 'offline' => ['Offline', 'bg-offline']] as $key => [$label, $dot])
                        <button type="button" data-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}"
                                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-2.5 py-1 text-slate-600 hover:border-brand-500 aria-pressed:border-brand-600 aria-pressed:bg-brand-600 aria-pressed:text-white">
                            @if ($dot)<span class="size-2 rounded-full {{ $dot }}"></span>@endif
                            {{ $label }} <span data-count="{{ $key }}" class="tabular-nums">0</span>
                        </button>
                    @endforeach
                </div>
            </div>
            <ul data-list class="thin-scroll max-h-64 flex-1 divide-y divide-slate-100 overflow-y-auto lg:max-h-none">
                <li class="px-4 py-8 text-center text-sm text-slate-500">Loading vehicles…</li>
            </ul>
        </aside>

        {{-- Map --}}
        <div data-map class="min-h-[420px] bg-slate-100"></div>
    </div>

    <p class="text-xs text-slate-500">
        <strong>Moving</strong> = {{ config('trackpro.tracking.moving_speed_kmh') }} km/h or faster ·
        <strong>Idle</strong> = standing still (the popup shows whether the ignition is on) ·
        <strong>Offline</strong> = no GPS data for {{ config('trackpro.tracking.offline_minutes') }} minutes.
        The map refreshes itself every {{ $refreshSeconds }} seconds while this tab is open.
    </p>
</div>
