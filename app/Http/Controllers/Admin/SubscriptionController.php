<?php

namespace App\Http\Controllers\Admin;

use App\Billing\SubscriptionService;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubscriptionRequest;
use App\Models\Company;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Super Admin: subscriptions of all companies.
 * Runs in "platform" context (set by the super.admin middleware), so every company is visible.
 * All changes go through App\Billing\SubscriptionService.
 */
class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter');   // expiring | expired | none
        $search = trim((string) $request->query('search'));
        $soon = now()->addDays(14)->toDateString();

        $companies = Company::query()
            ->with(['currentSubscription.plan'])
            ->withCount('vehicles')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($filter === 'expiring', fn ($q) => $q->whereHas('activeSubscriptions', fn ($s) => $s->where('ends_on', '<=', $soon)))
            ->when($filter === 'expired', fn ($q) => $q->whereIn('status', ['past_due', 'suspended'])
                ->whereHas('subscriptions', fn ($s) => $s->where('status', SubscriptionStatus::Expired->value)))
            ->when($filter === 'none', fn ($q) => $q->whereDoesntHave('activeSubscriptions'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'active' => Subscription::where('status', 'active')->count(),
            'expiring' => Subscription::where('status', 'active')->where('ends_on', '<=', $soon)->count(),
            'expired' => Subscription::where('status', 'expired')->distinct('company_id')->count('company_id'),
            'mrr' => (float) Subscription::where('status', 'active')
                ->selectRaw("sum(case when billing_cycle = 'yearly' then price / 12 else price end) as mrr")->value('mrr'),
        ];

        return view('admin.subscriptions.index', [
            'area' => 'admin',
            'companies' => $companies,
            'filter' => $filter,
            'search' => $search,
            'stats' => $stats,
        ]);
    }

    /** One company: current subscription, history, and the form to give a (new) plan. */
    public function company(Company $company): View
    {
        return view('admin.subscriptions.company', [
            'area' => 'admin',
            'company' => $company,
            'current' => $company->currentSubscription()->with('plan')->first(),
            'history' => Subscription::with(['plan', 'creator'])->where('company_id', $company->id)->orderByDesc('starts_on')->orderByDesc('id')->get(),
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->orderBy('price_monthly')->get(),
            'vehicleCount' => $company->vehicles()->count(),
            'userCount' => $company->users()->count(),
            'today' => now($company->timezone ?: 'UTC')->toDateString(),
        ]);
    }

    public function store(SubscriptionRequest $request, Company $company, SubscriptionService $service): RedirectResponse
    {
        $plan = $request->plan();
        $sub = $service->assign($company, $plan, $request->values(), $request->user()->id);

        return redirect()->route('admin.subscriptions.company', $company)
            ->with('success', "{$company->name} now has the {$plan->name} plan until {$sub->ends_on->format('d M Y')}.")
            ->with('warning', $this->limitWarning($company, $sub));
    }

    public function edit(string $subscription): View
    {
        $sub = $this->find($subscription);

        return view('admin.subscriptions.edit', [
            'area' => 'admin',
            'subscription' => $sub->load('plan'),
            'company' => Company::findOrFail($sub->company_id),
        ]);
    }

    public function update(SubscriptionRequest $request, string $subscription, SubscriptionService $service): RedirectResponse
    {
        $sub = $service->update($this->find($subscription), $request->values(), $request->user()->id);
        $company = Company::findOrFail($sub->company_id);

        return redirect()->route('admin.subscriptions.company', $company)
            ->with('success', 'Subscription saved.')
            ->with('warning', $this->limitWarning($company, $sub));
    }

    public function renew(Request $request, string $subscription, SubscriptionService $service): RedirectResponse
    {
        $data = $request->validate(['ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today']]);
        $sub = $service->renew($this->find($subscription), $data['ends_on'] ?? null, $request->user()->id);

        return back()->with('success', 'Subscription renewed until '.$sub->ends_on->format('d M Y').'.');
    }

    public function cancel(Request $request, string $subscription, SubscriptionService $service): RedirectResponse
    {
        $sub = $this->find($subscription);
        abort_unless($sub->status === SubscriptionStatus::Active, 422, 'Only an active subscription can be cancelled.');
        $service->cancel($sub, $request->user()->id);

        return back()->with('success', 'Subscription cancelled. The company\'s users can no longer log in.');
    }

    /** Explicit lookup (platform context is set by the super.admin middleware). */
    private function find(string $uid): Subscription
    {
        return Subscription::where('uid', $uid)->firstOrFail();
    }

    /** Message when the company already has more vehicles/users than the new limit allows. */
    private function limitWarning(Company $company, Subscription $sub): ?string
    {
        $vehicles = $company->vehicles()->count();
        $users = DB::table('users')->where('company_id', $company->id)->count();
        $parts = [];
        if ($vehicles > $sub->vehicle_limit) {
            $parts[] = "{$vehicles} vehicles (limit {$sub->vehicle_limit})";
        }
        if ($users > $sub->user_limit) {
            $parts[] = "{$users} users (limit {$sub->user_limit})";
        }

        return $parts
            ? 'Note: '.$company->name.' already has '.implode(' and ', $parts).'. Nothing is deleted, but they cannot add more until they are under the limit.'
            : null;
    }
}
