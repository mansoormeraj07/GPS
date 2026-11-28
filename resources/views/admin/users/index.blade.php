{{-- Super Admin: every user on the platform. --}}
@extends('layouts.app')

@section('title', 'Users')

@section('content')
<div class="mb-6">
    <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Super Admin</p>
    <h1 class="mt-1 text-2xl font-bold tracking-tight">All users</h1>
    <p class="mt-1 text-sm text-slate-500">Every login on the platform. Company Admins add and edit their own users.</p>
</div>

<section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <form method="GET" class="flex flex-wrap gap-3 p-5">
        <input type="search" name="search" value="{{ $search }}" placeholder="Search name or email…" class="form-input max-w-xs">
        <select name="company" class="form-input w-auto" aria-label="Company">
            <option value="">All companies</option>
            @foreach ($companies as $company)
                <option value="{{ $company->uid }}" @selected($companyUid === $company->uid)>{{ $company->name }}</option>
            @endforeach
        </select>
        <select name="role" class="form-input w-auto" aria-label="Role">
            <option value="">All roles</option>
            @foreach (\App\Enums\Role::cases() as $case)
                <option value="{{ $case->value }}" @selected($role === $case)>{{ $case->label() }}</option>
            @endforeach
        </select>
        <button class="btn-secondary" type="submit"><i data-lucide="search" class="size-4"></i> Filter</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm">
            <thead>
                <tr class="table-head">
                    <th class="px-5 py-2.5 font-semibold">User</th>
                    <th class="px-3 py-2.5 font-semibold">Company</th>
                    <th class="px-3 py-2.5 font-semibold">Role</th>
                    <th class="px-3 py-2.5 font-semibold">Status</th>
                    <th class="px-3 py-2.5 font-semibold">Last login</th>
                    <th class="px-5 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3">
                            <div class="font-semibold">{{ $user->name }}</div>
                            <div class="text-xs text-slate-500">{{ $user->email }}</div>
                        </td>
                        <td class="px-3 py-3">
                            @if ($user->company)
                                <a href="{{ route('admin.companies.edit', $user->company) }}" class="hover:text-brand-600">{{ $user->company->name }}</a>
                            @else
                                <span class="text-slate-400">Platform</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">{{ $user->role->label() }}</td>
                        <td class="px-3 py-3">
                            <span class="badge {{ $user->is_active ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-red-50 text-red-700 ring-red-600/20' }}">{{ $user->is_active ? 'Active' : 'Disabled' }}</span>
                        </td>
                        <td class="px-3 py-3 text-slate-500">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="px-5 py-3 text-right">
                            @if ($user->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                                    @csrf
                                    <button type="submit" class="{{ $user->is_active ? 'btn-danger' : 'btn-secondary' }} btn-sm">{{ $user->is_active ? 'Disable' : 'Enable' }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $users])
</section>
@endsection
