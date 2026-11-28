<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** JSON shape of an alert. "simulated" = true when caused by demo GPS data. */
class AlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uid,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'severity' => $this->severity,
            'title' => $this->title,
            'message' => $this->message,
            'source' => $this->source,
            'simulated' => $this->source === 'simulated',
            'vehicle' => $this->whenLoaded('vehicle', fn () => $this->vehicle ? ['id' => $this->vehicle->uid, 'registration_no' => $this->vehicle->registration_no] : null),
            'geofence' => $this->whenLoaded('geofence', fn () => $this->geofence ? ['id' => $this->geofence->uid, 'name' => $this->geofence->name] : null),
            'location' => isset($this->data['lat']) ? ['lat' => $this->data['lat'], 'lng' => $this->data['lng']] : null,
            'occurred_at' => $this->occurred_at?->toIso8601String(),
            'read_at' => $this->read_at?->toIso8601String(),
        ];
    }
}
