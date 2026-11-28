{{-- Super Admin: register a new company and its first Company Admin. --}}
@extends('layouts.app')

@section('title', 'Register company')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.companies') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← Companies</a>
    <h1 class="mt-2 text-2xl font-bold tracking-tight">Register a company</h1>
    <p class="mt-1 text-sm text-slate-500">Creates the company and its first Company Admin, who can then add their own users.</p>
</div>

<form method="POST" action="{{ route('admin.companies.store') }}" class="grid max-w-5xl gap-6 lg:grid-cols-2" novalidate>
    @csrf

    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <h2 class="mb-5 text-[15px] font-semibold">1. Company details</h2>
        @include('admin.companies._fields', ['company' => null])
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <h2 class="mb-1 text-[15px] font-semibold">2. First Company Admin</h2>
        <p class="mb-5 text-xs text-slate-500">This person logs in with these details and manages the company's users.</p>

        <div class="space-y-5">
            <div>
                <label for="admin_name" class="form-label">Full name *</label>
                <input id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required class="form-input" @error('admin_name') aria-invalid="true" @enderror>
                @error('admin_name') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="admin_email" class="form-label">Email (login) *</label>
                <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" required class="form-input" @error('admin_email') aria-invalid="true" @enderror>
                @error('admin_email') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="admin_phone" class="form-label">Phone</label>
                <input id="admin_phone" name="admin_phone" value="{{ old('admin_phone') }}" class="form-input">
            </div>
            <div>
                <label for="admin_password" class="form-label">Password *</label>
                <input id="admin_password" name="admin_password" type="password" required autocomplete="new-password" class="form-input" @error('admin_password') aria-invalid="true" @enderror>
                <p class="form-hint">At least 10 characters, with upper- and lower-case letters and a number.</p>
                @error('admin_password') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="admin_password_confirmation" class="form-label">Repeat password *</label>
                <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" required autocomplete="new-password" class="form-input">
            </div>
        </div>
    </section>

    <div class="flex gap-3 lg:col-span-2">
        <button type="submit" class="btn-primary"><i data-lucide="building-2" class="size-4"></i> Register company</button>
        <a href="{{ route('admin.companies') }}" class="btn-secondary">Cancel</a>
    </div>
</form>
@endsection
