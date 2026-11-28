{{-- Reset password: opened from the link in the email. --}}
@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('form')
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Choose a new password</h2>
            <p class="mt-1 text-sm text-slate-500">At least 10 characters, with upper- and lower-case letters and a number.</p>

            <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username"
                           class="form-input" @error('email') aria-invalid="true" @enderror>
                    @error('email') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="form-label">New password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" class="form-input" @error('password') aria-invalid="true" @enderror>
                    @error('password') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="form-label">New password again</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input">
                </div>

                <button type="submit" class="btn-primary w-full"><i data-lucide="key-round" class="size-4"></i> Save new password</button>
            </form>
@endsection
