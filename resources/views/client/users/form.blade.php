{{-- Company Admin: add a user (new) or edit one (existing). --}}
@extends('layouts.app')

@php $editing = $user->exists; @endphp

@section('title', $editing ? 'Edit user' : 'Add user')

@section('content')
<div class="mb-6">
    <a href="{{ route('client.users.index') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← Users</a>
    <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $editing ? 'Edit '.$user->name : 'Add a user' }}</h1>
</div>

<form method="POST" action="{{ $editing ? route('client.users.update', $user) : route('client.users.store') }}"
      class="max-w-2xl rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="name" class="form-label">Full name *</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="form-input" @error('name') aria-invalid="true" @enderror>
            @error('name') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="form-label">Email (login) *</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="form-input" @error('email') aria-invalid="true" @enderror>
            @error('email') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phone" class="form-label">Phone</label>
            <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-input">
        </div>

        <div class="sm:col-span-2">
            <label for="role" class="form-label">Role *</label>
            <select id="role" name="role" class="form-input" @disabled($editing && $user->id === auth()->id())>
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role', $user->role?->value ?? 'viewer') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            @if ($editing && $user->id === auth()->id())
                <input type="hidden" name="role" value="{{ $user->role->value }}">
                <p class="form-hint">You cannot change your own role.</p>
            @endif
            @error('role') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="form-label">{{ $editing ? 'New password' : 'Password *' }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password" class="form-input" @error('password') aria-invalid="true" @enderror>
            <p class="form-hint">{{ $editing ? 'Leave empty to keep the current password.' : 'At least 10 characters, upper- and lower-case letters and a number.' }}</p>
            @error('password') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="form-label">Repeat password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-input">
        </div>

        @if ($editing && $user->id !== auth()->id())
            <div class="sm:col-span-2">
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="size-4 rounded border-slate-300 text-brand-600">
                    Active (can log in)
                </label>
            </div>
        @endif
    </div>

    <div class="mt-6 flex gap-3">
        <button type="submit" class="btn-primary">{{ $editing ? 'Save changes' : 'Add user' }}</button>
        <a href="{{ route('client.users.index') }}" class="btn-secondary">Cancel</a>
    </div>
</form>
@endsection
