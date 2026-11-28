<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** JSON shape of a GPS device for company users. Secrets (tokens, passwords) are never included. */
class GpsDeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uid,
            'imei' => $this->imei,
            'model' => $this->model,
            'status' => $this->status?->value,
            'protocol' => $this->protocol,
            'connection' => $this->connectionStatus()->value,
            'is_simulated' => $this->is_simulated,
            'vehicle_id' => $this->whenLoaded('vehicle', fn () => $this->vehicle?->uid),
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
        ];
    }
}
