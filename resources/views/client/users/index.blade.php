{{-- Company Admin: users of their own company. --}}
@extends('layouts.app')

@section('title', 'Users')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">{{ $company->name }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Users</h1>
        <p class="mt-1 text-sm text-slate-500">People who can log in to your company's account · plan limit {{ $company->max_users }} active users</p>
    </div>
    <a href="{{ route('client.users.create') }}" class="btn-primary"><i data-lucide="user-plus" class="size-4"></i> Add user</a>
</div>

<section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[680px] text-sm">
            <thead>
                <tr class="table-head">
                    <th class="px-5 py-2.5 font-semibold">User</th>
                    <th class="px-3 py-2.5 font-semibold">Role</th>
                    <th class="px-3 py-2.5 font-semibold">Status</th>
                    <th class="px-3 py-2.5 font-semibold">Last login</th>
                    <th class="px-5 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex size-8 items-center justify-center rounded-full bg-navy-900 text-[11px] font-bold text-white">{{ $user->initials() }}</span>
                                <div>
                                    <div class="font-semibold">{{ $user->name }} @if ($user->id === auth()->id())<span class="text-xs font-normal text-slate-400">(you)</span>@endif</div>
                                    <div class="text-xs text-slate-500">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3">{{ $user->role->label() }}</td>
                        <td class="px-3 py-3">
                            <span class="badge {{ $user->is_active ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">{{ $user->is_active ? 'Active' : 'Deactivated' }}</span>
                        </td>
                        <td class="px-3 py-3 text-slate-500">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('client.users.edit', $user) }}" class="btn-secondary btn-sm">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $users])
</section>

<p class="mt-4 text-xs text-slate-500">
    <strong>Company Admin:</strong> everything, including users. <strong>Operator:</strong> tracking, vehicles, geofences, alerts. <strong>Viewer:</strong> read-only.
</p>
@endsection
