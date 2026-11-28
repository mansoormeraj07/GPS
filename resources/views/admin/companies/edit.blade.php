{{-- Super Admin: edit one company, suspend/activate it, see its users. --}}
@extends('layouts.app')

@section('title', $company->name)

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <a href="{{ route('admin.companies') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← Companies</a>
        <h1 class="mt-2 flex items-center gap-3 text-2xl font-bold tracking-tight">
            {{ $company->name }}
            <span class="badge {{ $company->status->badgeClasses() }}">{{ $company->status->label() }}</span>
        </h1>
        <p class="mt-1 text-sm text-slate-500">{{ $users->count() }} users · {{ $vehicleCount }} vehicles · created {{ $company->created_at?->format('d M Y') }}</p>
    </div>

    <div class="flex flex-wrap gap-2">
    <a href="{{ route('admin.subscriptions.company', $company) }}" class="btn-secondary"><i data-lucide="credit-card" class="size-4"></i> Subscription</a>
    @if ($company->status === \App\Enums\CompanyStatus::Suspended)
        <form method="POST" action="{{ route('admin.companies.activate', $company) }}">
            @csrf
            <button class="btn-primary" type="submit"><i data-lucide="circle-check" class="size-4"></i> Activate company</button>
        </form>
    @else
        <form method="POST" action="{{ route('admin.companies.suspend', $company) }}"
              onsubmit="return confirm(@js('Suspend '.$company->name.'? Its users will not be able to log in.'))">
            @csrf
            <button class="btn-danger" type="submit"><i data-lucide="ban" class="size-4"></i> Suspend company</button>
        </form>
    @endif
    </div>
</div>

<div class="grid gap-6 xl:grid-cols-5">
    <form method="POST" action="{{ route('admin.companies.update', $company) }}" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm xl:col-span-3" novalidate>
        @csrf
        @method('PUT')
        <h2 class="mb-5 text-[15px] font-semibold">Company details</h2>
        @include('admin.companies._fields', ['company' => $company])
        <div class="mt-6">
            <button type="submit" class="btn-primary">Save changes</button>
        </div>
    </form>

    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm xl:col-span-2">
        <header class="flex items-center justify-between px-5 pt-5 pb-3">
            <h2 class="text-[15px] font-semibold">Users</h2>
            <a href="{{ route('admin.users', ['company' => $company->uid]) }}" class="text-xs font-semibold text-brand-600">Manage →</a>
        </header>
        <ul class="divide-y divide-slate-100">
            @forelse ($users as $user)
                <li class="flex items-center gap-3 px-5 py-3">
                    <span class="flex size-8 items-center justify-center rounded-full bg-navy-900 text-[11px] font-bold text-white">{{ $user->initials() }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-semibold">{{ $user->name }}</div>
                        <div class="truncate text-xs text-slate-500">{{ $user->email }}</div>
                    </div>
                    <div class="text-right text-xs">
                        <div class="font-medium text-slate-700">{{ $user->role->label() }}</div>
                        <div class="{{ $user->is_active ? 'text-green-700' : 'text-red-600' }}">{{ $user->is_active ? 'Active' : 'Disabled' }}</div>
                    </div>
                </li>
            @empty
                <li class="px-5 py-6 text-center text-sm text-slate-500">No users yet.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
