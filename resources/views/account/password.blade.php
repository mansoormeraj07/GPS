{{-- My account → Change password (every logged-in user). --}}
@extends('layouts.app')

@section('title', 'Change password')

@section('content')
<div class="mb-6">
    <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">My account</p>
    <h1 class="mt-1 text-2xl font-bold tracking-tight">Change password</h1>
    <p class="mt-1 text-sm text-slate-500">{{ auth()->user()->email }}</p>
</div>

<form method="POST" action="{{ route('account.password.update') }}" novalidate
      class="max-w-lg space-y-5 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
    @csrf
    @method('PUT')

    <div>
        <label for="current_password" class="form-label">Current password</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="form-input" @error('current_password') aria-invalid="true" @enderror>
        @error('current_password') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="password" class="form-label">New password</label>
        <input id="password" name="password" type="password" required autocomplete="new-password" class="form-input" @error('password') aria-invalid="true" @enderror>
        <p class="form-hint">At least 10 characters, with upper- and lower-case letters and a number.</p>
        @error('password') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="password_confirmation" class="form-label">New password again</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input">
    </div>

    <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-5">
        <p class="text-xs text-slate-500">You stay logged in here. Other devices will be logged out.</p>
        <button type="submit" class="btn-primary"><i data-lucide="key-round" class="size-4"></i> Change password</button>
    </div>
</form>
@endsection
