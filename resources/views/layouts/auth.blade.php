{{-- Page frame for the pages people see before logging in: log in, forgot password, reset password. --}}
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Log in') · {{ $brand['name'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.brand-head')
</head>
<body class="min-h-full bg-navy-900">
<div class="flex min-h-screen">
    {{-- Left: brand panel (large screens) --}}
    <div class="relative hidden flex-1 flex-col justify-between overflow-hidden p-12 lg:flex">
        <div class="pointer-events-none absolute -top-40 -left-40 size-[520px] rounded-full bg-brand-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-32 bottom-0 size-[420px] rounded-full bg-brand-600/20 blur-3xl"></div>

        <div class="relative flex items-center gap-3">
            @if ($brand['logoUrl'])
                <div class="flex h-14 items-center rounded-xl bg-white px-3 shadow-lg"><img src="{{ $brand['logoUrl'] }}" alt="{{ $brand['name'] }}" class="h-10 w-auto max-w-[240px] object-contain"></div>
            @else
                <div class="flex size-11 items-center justify-center rounded-xl bg-brand-500 shadow-lg shadow-brand-500/40">
                    <i data-lucide="map-pin" class="size-6 text-white"></i>
                </div>
                <div class="text-2xl font-bold tracking-tight text-white">{{ $brand['first'] }} @if ($brand['last'] !== '')<span class="text-brand-500">{{ $brand['last'] }}</span>@endif</div>
            @endif
        </div>

        <div class="relative max-w-md">
            <h1 class="text-4xl leading-tight font-bold tracking-tight text-white">{{ $brand['tagline'] }}</h1>
            <p class="mt-4 text-base text-blue-100/70">Live tracking, trip history, geofences and reports for your whole fleet, with each company's data kept completely separate.</p>
        </div>

        <div class="relative flex items-center gap-2 text-xs text-blue-200/60">
            <i data-lucide="shield-check" class="size-4"></i> Encrypted connection · company-isolated data
        </div>
    </div>

    {{-- Right: login form --}}
    <div class="flex w-full items-center justify-center bg-white p-6 sm:p-10 lg:max-w-xl lg:rounded-l-3xl">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                @if ($brand['logoUrl'])
                    <img src="{{ $brand['logoUrl'] }}" alt="{{ $brand['name'] }}" class="h-10 w-auto max-w-[200px] object-contain">
                @else
                    <div class="flex size-10 items-center justify-center rounded-xl bg-brand-500"><i data-lucide="map-pin" class="size-5 text-white"></i></div>
                    <div class="text-xl font-bold tracking-tight">{{ $brand['first'] }} @if ($brand['last'] !== '')<span class="text-brand-600">{{ $brand['last'] }}</span>@endif</div>
                @endif
            </div>

            @yield('form')

            @if ($brand['supportEmail'] || $brand['supportPhone'])
                <div class="mt-8 border-t border-slate-100 pt-5 text-sm text-slate-500">
                    <div class="font-medium text-slate-700">Need help?</div>
                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
                        @if ($brand['supportEmail'])
                            <a href="mailto:{{ $brand['supportEmail'] }}" class="inline-flex items-center gap-1.5 hover:text-brand-600"><i data-lucide="mail" class="size-4"></i> {{ $brand['supportEmail'] }}</a>
                        @endif
                        @if ($brand['supportPhone'])
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $brand['supportPhone']) }}" class="inline-flex items-center gap-1.5 hover:text-brand-600"><i data-lucide="phone" class="size-4"></i> {{ $brand['supportPhone'] }}</a>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@include('partials.install-app')
</body>
</html>
