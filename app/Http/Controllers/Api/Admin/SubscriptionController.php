<?php

namespace App\Http\Controllers\Api\Admin;

use App\Billing\SubscriptionService;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubscriptionRequest;
use App\Http\Resources\SubscriptionResource;
use App\Models\Company;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Super Admin API: plans and subscriptions of all companies. */
class SubscriptionController extends Controller
{
    public function plans(): JsonResponse
    {
        return response()->json(['data' => Plan::orderBy('sort_order')->get()->map(fn (Plan $p) => [
            'id' => $p->uid, 'code' => $p->code, 'name' => $p->name,
            'price_monthly' => (float) $p->price_monthly, 'price_yearly' => $p->price_yearly !== null ? (float) $p->price_yearly : null,
            'currency' => $p->currency, 'max_vehicles' => $p->max_vehicles, 'max_users' => $p->max_users,
            'history_days' => $p->history_days, 'is_trial' => $p->is_trial, 'is_active' => $p->is_active,
        ])]);
    }

    public function forCompany(Company $company): AnonymousResourceCollection
    {
        return SubscriptionResource::collection(
            Subscription::with('plan')->where('company_id', $company->id)->orderByDesc('starts_on')->get()
        );
    }

    public function store(SubscriptionRequest $request, Company $company, SubscriptionService $service): JsonResponse
    {
        $sub = $service->assign($company, $request->plan(), $request->values(), $request->user()->id);

        return (new SubscriptionResource($sub->load('plan')))->response()->setStatusCode(201);
    }

    public function renew(Request $request, string $subscription, SubscriptionService $service): SubscriptionResource
    {
        $data = $request->validate(['ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today']]);
        $sub = $service->renew(Subscription::where('uid', $subscription)->firstOrFail(), $data['ends_on'] ?? null, $request->user()->id);

        return new SubscriptionResource($sub->load('plan'));
    }
}
