{{-- Forgot password: ask for the email, send a reset link. --}}
@extends('layouts.auth')

@section('title', 'Forgot password')

@section('form')
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Forgot your password?</h2>
            <p class="mt-1 text-sm text-slate-500">Type the email you log in with. We will email you a link to choose a new password.</p>

            @if (session('status'))
                <div class="mt-6 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5" novalidate>
                @csrf
                <div>
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="form-input" @error('email') aria-invalid="true" @enderror>
                    @error('email') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn-primary w-full"><i data-lucide="mail" class="size-4"></i> Send reset link</button>
            </form>

            <a href="{{ route('login') }}" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600 hover:underline">
                <i data-lucide="arrow-left" class="size-4"></i> Back to log in
            </a>
@endsection
