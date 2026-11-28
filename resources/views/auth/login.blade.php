{{-- Login page for everyone (Super Admin and company users). --}}
@extends('layouts.auth')

@section('title', 'Log in')

@section('form')
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Log in</h2>
            <p class="mt-1 text-sm text-slate-500">Use the email and password from your administrator.</p>

            @if (session('status'))
                <div class="mt-6 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-8 space-y-5" novalidate>
                @csrf

                <div>
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="form-input" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <p id="email-error" class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-baseline justify-between">
                        <label for="password" class="form-label">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand-600 hover:underline">Forgot password?</a>
                    </div>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="form-input">
                    @error('password')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Keep me logged in on this computer
                </label>

                <button type="submit" class="btn-primary w-full">
                    <i data-lucide="log-in" class="size-4"></i> Log in
                </button>
            </form>
@endsection
