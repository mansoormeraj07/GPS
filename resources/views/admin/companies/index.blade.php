{{-- Super Admin: list of all client companies. --}}
@extends('layouts.app')

@section('title', 'Companies')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Super Admin</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Companies</h1>
        <p class="mt-1 text-sm text-slate-500">Every client company on TrackPro GPS</p>
    </div>
    <a href="{{ route('admin.companies.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Register company</a>
</div>

<section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <form method="GET" class="flex flex-wrap gap-3 p-5">
        <input type="search" name="search" value="{{ $search }}" placeholder="Search name or email…" class="form-input max-w-xs">
        <select name="status" class="form-input w-auto" aria-label="Status">
            <option value="">All statuses</option>
            @foreach (\App\Enums\CompanyStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>
            @endforeach
        </select>
        <button class="btn-secondary" type="submit"><i data-lucide="search" class="size-4"></i> Filter</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-sm">
            <thead>
                <tr class="table-head">
                    <th class="px-5 py-2.5 font-semibold">Company</th>
                    <th class="px-3 py-2.5 font-semibold">Status</th>
                    <th class="px-3 py-2.5 text-right font-semibold">Users</th>
                    <th class="px-3 py-2.5 text-right font-semibold">Vehicles</th>
                    <th class="px-3 py-2.5 font-semibold">Contact</th>
                    <th class="px-5 py-2.5 font-semibold">Created</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($companies as $company)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.companies.edit', $company) }}" class="font-semibold text-slate-900 hover:text-brand-600">{{ $company->name }}</a>
                            <div class="text-xs text-slate-500">{{ $company->timezone }}</div>
                        </td>
                        <td class="px-3 py-3"><span class="badge {{ $company->status->badgeClasses() }}">{{ $company->status->label() }}</span></td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ $company->users_count }} / {{ $company->max_users }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ $company->vehicles_count }} / {{ $company->max_vehicles }}</td>
                        <td class="px-3 py-3">
                            <div>{{ $company->contact_name ?: '—' }}</div>
                            <div class="text-xs text-slate-500">{{ $company->contact_email }}</div>
                        </td>
                        <td class="px-5 py-3 text-slate-500">{{ $company->created_at?->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No companies found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $companies])
</section>
@endsection
