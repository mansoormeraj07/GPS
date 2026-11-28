{{-- Super Admin: one company's subscription – current plan, renew / change / cancel, history. --}}
@extends('layouts.app')

@section('title', 'Subscription · '.$company->name)

@section('content')
@php $days = $current?->daysLeft($company->timezone); @endphp

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <a href="{{ route('admin.subscriptions') }}" class="text-sm font-medium text-slate-500 hover:text-brand-600">← Subscriptions</a>
        <h1 class="mt-2 flex items-center gap-3 text-2xl font-bold tracking-tight">
            {{ $company->name }}
            <span class="badge {{ $company->status->badgeClasses() }}">{{ $company->status->label() }}</span>
        </h1>
        <p class="mt-1 text-sm text-slate-500">{{ $vehicleCount }} vehicles · {{ $userCount }} users · time zone {{ $company->timezone }}</p>
    </div>
    <a href="{{ route('admin.companies.edit', $company) }}" class="btn-secondary"><i data-lucide="building-2" class="size-4"></i> Company details</a>
</div>

<div class="grid gap-6 xl:grid-cols-5">
    <div class="space-y-6 xl:col-span-3">
        {{-- Current subscription --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-[15px] font-semibold">Current subscription</h2>
            @if ($current)
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="text-xl font-bold">{{ $current->plan?->name }}</div>
                        <div class="text-sm text-slate-500">{{ ucfirst($current->billing_cycle) }} · {{ $current->currency }} {{ number_format((float) $current->price, 2) }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm text-slate-500">{{ $current->starts_on->format('d M Y') }} – {{ $current->ends_on->format('d M Y') }}</div>
                        <div class="text-sm font-semibold {{ $days <= 7 ? 'text-red-600' : ($days <= 14 ? 'text-amber-700' : 'text-green-700') }}">
                            {{ $days === 0 ? 'Ends today' : ($days === 1 ? 'Ends tomorrow' : $days.' days left') }}
                        </div>
                    </div>
                </div>

                <dl class="mt-5 grid grid-cols-2 gap-4 text-sm">
                    @foreach ([['Vehicles', $vehicleCount, $current->vehicle_limit], ['Users', $userCount, $current->user_limit]] as [$label, $used, $limit])
                        @php $pct = $limit ? min(100, round($used / $limit * 100)) : 0; @endphp
                        <div>
                            <dt class="flex justify-between text-slate-500"><span>{{ $label }}</span><span class="tabular-nums {{ $used > $limit ? 'font-semibold text-red-600' : '' }}">{{ $used }} / {{ $limit }}</span></dt>
                            <dd class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $used > $limit ? 'bg-red-500' : ($pct >= 90 ? 'bg-amber-500' : 'bg-brand-500') }}" style="width: {{ $pct }}%"></div>
                            </dd>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-6 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-5">
                    <form method="POST" action="{{ route('admin.subscriptions.renew', $current->uid) }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        <div>
                            <label for="renew_ends_on" class="form-label">Renew until</label>
                            <input id="renew_ends_on" name="ends_on" type="date" min="{{ $today }}" class="form-input">
                        </div>
                        <button type="submit" class="btn-primary"><i data-lucide="refresh-cw" class="size-4"></i> Renew</button>
                    </form>
                    <a href="{{ route('admin.subscriptions.edit', $current->uid) }}" class="btn-secondary"><i data-lucide="pencil" class="size-4"></i> Change</a>
                    <form method="POST" action="{{ route('admin.subscriptions.cancel', $current->uid) }}" class="ml-auto"
                          onsubmit="return confirm(@js('Cancel the subscription of '.$company->name.'? Its users will no longer be able to log in.'))">
                        @csrf
                        <button type="submit" class="btn-danger"><i data-lucide="ban" class="size-4"></i> Cancel</button>
                    </form>
                </div>
                <p class="form-hint mt-2">Renew with an empty date = one more {{ $current->billing_cycle === 'yearly' ? 'year' : 'month' }}.</p>
            @else
                <p class="text-sm text-slate-500">This company has no active subscription. Give it a plan below.</p>
            @endif
        </section>

        {{-- History --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <h2 class="px-6 pt-5 pb-3 text-[15px] font-semibold">History</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr class="table-head">
                            <th class="px-6 py-2.5 font-semibold">Plan</th>
                            <th class="px-3 py-2.5 font-semibold">Period</th>
                            <th class="px-3 py-2.5 text-right font-semibold">Limits</th>
                            <th class="px-3 py-2.5 text-right font-semibold">Price</th>
                            <th class="px-6 py-2.5 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($history as $sub)
                            <tr>
                                <td class="px-6 py-3">
                                    <div class="font-medium">{{ $sub->plan?->name }}</div>
                                    @if ($sub->notes)<div class="text-xs text-slate-500">{{ $sub->notes }}</div>@endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $sub->starts_on->format('d M Y') }} – {{ $sub->ends_on->format('d M Y') }}</td>
                                <td class="px-3 py-3 text-right whitespace-nowrap tabular-nums text-slate-600">{{ $sub->vehicle_limit }} veh. · {{ $sub->user_limit }} users</td>
                                <td class="px-3 py-3 text-right whitespace-nowrap tabular-nums">{{ $sub->currency }} {{ number_format((float) $sub->price, 2) }}</td>
                                <td class="px-6 py-3"><span class="badge {{ $sub->status->badgeClasses() }}">{{ $sub->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">No subscriptions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Give a (new) plan --}}
    <form method="POST" action="{{ route('admin.subscriptions.store', $company) }}" class="h-fit rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm xl:col-span-2" novalidate
          x-data="{ cycle: @js(old('billing_cycle', 'monthly')) }">
        @csrf
        <h2 class="text-[15px] font-semibold">{{ $current ? 'Change plan' : 'Give a plan' }}</h2>
        <p class="mb-5 text-sm text-slate-500">{{ $current ? 'Starts a new subscription; the current one is marked "replaced".' : 'The company\'s vehicle and user limits are set from the plan.' }}</p>

        <div class="space-y-4">
            <div>
                <label for="plan" class="form-label">Plan *</label>
                <select id="plan" name="plan" class="form-input" required>
                    <option value="">Choose a plan…</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->uid }}" @selected(old('plan') === $plan->uid)>
                            {{ $plan->name }} – {{ $plan->currency }} {{ number_format((float) $plan->price_monthly, 0) }}/month · {{ $plan->max_vehicles }} vehicles
                        </option>
                    @endforeach
                </select>
                @error('plan') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="billing_cycle" class="form-label">Billing *</label>
                <select id="billing_cycle" name="billing_cycle" class="form-input" x-model="cycle">
                    <option value="monthly">Monthly (1 month)</option>
                    <option value="yearly">Yearly (1 year)</option>
                    <option value="custom">Custom end date</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="starts_on" class="form-label">Starts *</label>
                    <input id="starts_on" name="starts_on" type="date" value="{{ old('starts_on', $today) }}" class="form-input" required>
                    @error('starts_on') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div x-show="cycle === 'custom'" x-cloak>
                    <label for="ends_on" class="form-label">Last day *</label>
                    <input id="ends_on" name="ends_on" type="date" value="{{ old('ends_on') }}" class="form-input" :disabled="cycle !== 'custom'">
                    @error('ends_on') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <details class="rounded-xl border border-slate-200 px-4 py-3" @if ($errors->hasAny(['vehicle_limit', 'user_limit', 'price'])) open @endif>
                <summary class="cursor-pointer text-sm font-medium text-slate-700">Special limits or price (optional)</summary>
                <div class="mt-3 grid grid-cols-3 gap-3">
                    <div>
                        <label for="vehicle_limit" class="form-label">Vehicles</label>
                        <input id="vehicle_limit" name="vehicle_limit" type="number" min="1" value="{{ old('vehicle_limit') }}" class="form-input" placeholder="plan">
                        @error('vehicle_limit') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="user_limit" class="form-label">Users</label>
                        <input id="user_limit" name="user_limit" type="number" min="1" value="{{ old('user_limit') }}" class="form-input" placeholder="plan">
                        @error('user_limit') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="price" class="form-label">Price</label>
                        <input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price') }}" class="form-input" placeholder="plan">
                        @error('price') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="form-hint mt-2">Leave empty to use the plan's values.</p>
            </details>

            <div>
                <label for="notes" class="form-label">Notes</label>
                <input id="notes" name="notes" value="{{ old('notes') }}" maxlength="1000" class="form-input" placeholder="e.g. invoice number, discount reason">
            </div>
        </div>

        <button type="submit" class="btn-primary mt-6 w-full justify-center"><i data-lucide="circle-check" class="size-4"></i> {{ $current ? 'Change plan' : 'Start subscription' }}</button>
    </form>
</div>
@endsection
