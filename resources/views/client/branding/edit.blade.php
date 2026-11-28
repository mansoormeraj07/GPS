{{-- Company Admin: the company's own logo. Shown only to this company's users (menu and reports). --}}
@extends('layouts.app')

@section('title', 'Company logo')

@section('content')
<div class="mb-6">
    <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">{{ $company->name }}</p>
    <h1 class="mt-1 text-2xl font-bold tracking-tight">Company logo</h1>
    <p class="mt-1 text-sm text-slate-500">Your logo appears in the menu for all users of {{ $company->name }}, and at the top of your PDF reports.</p>
</div>

<div class="grid gap-6 xl:grid-cols-5">
    <form method="POST" action="{{ route('client.branding.update') }}" enctype="multipart/form-data" novalidate
          class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm xl:col-span-3">
        @csrf
        @method('PUT')

        <div class="form-label">Current logo</div>
        <div class="flex h-24 items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $company->name }} logo" class="max-h-16 w-auto max-w-full object-contain">
            @else
                <span class="text-sm text-slate-400">No logo yet – the {{ $platformName }} name is shown</span>
            @endif
        </div>

        <label for="logo" class="form-label mt-5">Upload a new logo</label>
        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"
               class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
        <p class="form-hint">PNG, JPG or WEBP, at most 1 MB. A wide logo on a transparent or white background works best. SVG is not accepted.</p>
        @error('logo') <p class="form-error">{{ $message }}</p> @enderror

        @if ($logoUrl)
            <label class="mt-4 flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remove_logo" value="1" class="size-4 rounded border-slate-300 text-red-600"> Remove our logo
            </label>
        @endif

        <div class="mt-6 flex justify-end">
            <button type="submit" class="btn-primary"><i data-lucide="upload" class="size-4"></i> Save</button>
        </div>
    </form>

    <aside class="rounded-2xl border border-slate-200/80 bg-white p-6 text-sm text-slate-600 shadow-sm xl:col-span-2">
        <h2 class="flex items-center gap-2 font-semibold text-slate-900"><i data-lucide="info" class="size-4 text-brand-600"></i> Good to know</h2>
        <ul class="mt-3 list-disc space-y-2 pl-5">
            <li>Only Company Admins can change the logo. All your users see it.</li>
            <li>Other companies never see your logo.</li>
            <li>The menu shows "Powered by {{ $platformName }}" under your logo.</li>
        </ul>
    </aside>
</div>
@endsection
