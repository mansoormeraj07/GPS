<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;

/** GET /api/v1/subscription – the caller's own company's current subscription (read-only). */
class SubscriptionController extends Controller
{
    public function show(): JsonResponse
    {
        $current = Subscription::with('plan')->where('status', 'active')->orderByDesc('ends_on')->first();

        return response()->json(['data' => $current ? new SubscriptionResource($current) : null]);
    }
}
