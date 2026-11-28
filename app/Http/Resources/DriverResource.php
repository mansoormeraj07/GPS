<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** JSON shape of a driver. */
class DriverResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uid,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'license_no' => $this->license_no,
            'license_expiry' => $this->license_expiry?->toDateString(),
            'status' => $this->status,
            'current_vehicle' => $this->whenLoaded('currentVehicle', fn () => $this->currentVehicle ? [
                'id' => $this->currentVehicle->uid,
                'registration_no' => $this->currentVehicle->registration_no,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
