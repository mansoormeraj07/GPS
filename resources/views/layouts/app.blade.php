{{--
    Main layout used by every page.
    Pages use it with:  @extends('layouts.app')  and fill  @section('content').
    $area is 'admin' (Super Admin) or 'client' (company users) and decides which menu is shown.
--}}
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $brand['name'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.brand-head')
</head>
<body class="h-full">
<div x-data="layout" class="flex h-full overflow-hidden">

    @include('partials.sidebar', ['area' => $area])

    <div class="flex min-w-0 flex-1 flex-col">
        @include('partials.topbar', ['area' => $area])

        <main class="thin-scroll flex-1 overflow-y-auto">
            @include('partials.sample-banner')
            @include('partials.subscription-banner')
            <div class="mx-auto w-full max-w-[1600px] p-4 sm:p-6 lg:p-8">
                @include('partials.flash')
                @yield('content')
            </div>
        </main>
    </div>
</div>
@include('partials.install-app')
</body>
</html>
