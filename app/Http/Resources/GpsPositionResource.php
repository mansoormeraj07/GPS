<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** JSON shape of one GPS point. "source" tells you whether it is real ("device") or demo ("simulated"). */
class GpsPositionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vehicle_id' => $this->whenLoaded('vehicle', fn () => $this->vehicle?->uid),
            'recorded_at' => $this->recorded_at?->toIso8601String(),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'speed_kmh' => $this->speed_kmh,
            'heading' => $this->heading,
            'satellites' => $this->satellites,
            'ignition' => $this->ignition,
            'source' => $this->source,
        ];
    }
}
