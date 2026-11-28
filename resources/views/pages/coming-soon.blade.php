{{-- Placeholder for menu items that are built in later phases. --}}
@extends('layouts.app')

@section('title', $item['label'])

@section('content')
<div class="flex min-h-[60vh] flex-col items-center justify-center text-center">
    <div class="flex size-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
        <i data-lucide="{{ $item['icon'] }}" class="size-8"></i>
    </div>
    <h1 class="mt-5 text-2xl font-bold tracking-tight">{{ $item['label'] }}</h1>
    <p class="mt-2 flex items-center gap-1.5 text-sm text-slate-500">
        <i data-lucide="construction" class="size-4"></i> This page is planned for Phase {{ $item['phase'] }}.
    </p>
    <a href="{{ route($area === 'admin' ? 'admin.dashboard' : 'client.dashboard') }}"
       class="mt-6 rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-600/30 hover:bg-brand-700">
        Back to dashboard
    </a>
</div>
@endsection
