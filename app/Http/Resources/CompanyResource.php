<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** JSON shape of a company. "id" is the public uid, never the internal number. */
class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uid,
            'name' => $this->name,
            'slug' => $this->slug,
            'status' => $this->status->value,
            'timezone' => $this->timezone,
            'country' => $this->country,
            'contact_name' => $this->contact_name,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'max_vehicles' => $this->max_vehicles,
            'max_users' => $this->max_users,
            'users_count' => $this->whenCounted('users'),
            'vehicles_count' => $this->whenCounted('vehicles'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
