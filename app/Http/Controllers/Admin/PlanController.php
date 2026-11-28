<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlanRequest;
use App\Models\Plan;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Super Admin: the price list (subscription plans).
 * Changing a plan does NOT change existing subscriptions – they keep the limits and price
 * they were sold with. A plan in use cannot be deleted; switch it off instead.
 */
class PlanController extends Controller
{
    public function index(): View
    {
        return view('admin.plans.index', [
            'area' => 'admin',
            'plans' => Plan::withCount(['subscriptions as active_count' => fn ($q) => $q->where('status', 'active')])
                ->orderBy('sort_order')->orderBy('price_monthly')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.plans.form', [
            'area' => 'admin',
            'plan' => new Plan(['currency' => 'AED', 'history_days' => 90, 'is_active' => true, 'max_vehicles' => 10, 'max_users' => 5, 'price_monthly' => 0]),
        ]);
    }

    public function store(PlanRequest $request): RedirectResponse
    {
        $plan = Plan::create($request->validated());
        Audit::log('plan.created', $plan, ['code' => $plan->code]);

        return redirect()->route('admin.plans')->with('success', "Plan \"{$plan->name}\" created.");
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.form', ['area' => 'admin', 'plan' => $plan]);
    }

    public function update(PlanRequest $request, Plan $plan): RedirectResponse
    {
        $plan->fill($request->validated());
        $changes = array_keys($plan->getDirty());
        $plan->save();
        Audit::log('plan.updated', $plan, ['fields' => $changes]);

        return redirect()->route('admin.plans')->with('success', 'Plan saved. Existing subscriptions keep their current limits and price.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->subscriptions()->exists()) {
            return back()->with('error', "\"{$plan->name}\" has been used by subscriptions and cannot be deleted. Switch it off instead.");
        }
        $plan->delete();
        Audit::log('plan.deleted', $plan, ['code' => $plan->code]);

        return redirect()->route('admin.plans')->with('success', "Plan \"{$plan->name}\" deleted.");
    }
}
