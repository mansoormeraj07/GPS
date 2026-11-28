<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** JSON shape of a subscription. */
class SubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uid,
            'plan' => $this->whenLoaded('plan', fn () => ['code' => $this->plan->code, 'name' => $this->plan->name]),
            'status' => $this->status->value,
            'billing_cycle' => $this->billing_cycle,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on->toDateString(),
            'days_left' => $this->daysLeft(),
            'vehicle_limit' => $this->vehicle_limit,
            'user_limit' => $this->user_limit,
            'price' => (float) $this->price,
            'currency' => $this->currency,
        ];
    }
}
