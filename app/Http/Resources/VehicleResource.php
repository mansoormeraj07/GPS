<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** JSON shape of a vehicle. company_id is never shown: it is always the caller's own company. */
class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uid,
            'registration_no' => $this->registration_no,
            'name' => $this->name,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->year,
            'type' => $this->type,
            'status' => $this->status,
            'speed_limit_kmh' => $this->speed_limit_kmh,
            'gps_device' => $this->whenLoaded('gpsDevice', fn () => $this->gpsDevice ? [
                'id' => $this->gpsDevice->uid,
                'imei' => $this->gpsDevice->imei,
                'model' => $this->gpsDevice->model,
                'is_simulated' => $this->gpsDevice->is_simulated,
                'connection' => $this->gpsDevice->connectionStatus()->value,
                'last_seen_at' => $this->gpsDevice->last_seen_at?->toIso8601String(),
            ] : null),
            'driver' => $this->whenLoaded('currentDriver', fn () => $this->currentDriver ? [
                'id' => $this->currentDriver->uid,
                'name' => $this->currentDriver->name,
                'phone' => $this->currentDriver->phone,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
