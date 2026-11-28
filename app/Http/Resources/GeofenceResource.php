<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** JSON shape of a geofence. */
class GeofenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uid,
            'name' => $this->name,
            'type' => $this->type,
            'center' => $this->type === 'circle' ? ['lat' => $this->center_lat, 'lng' => $this->center_lng] : null,
            'radius_m' => $this->radius_m,
            'polygon' => $this->type === 'polygon' ? $this->polygon : null,
            'color' => $this->color,
            'alert_on_enter' => $this->alert_on_enter,
            'alert_on_exit' => $this->alert_on_exit,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
