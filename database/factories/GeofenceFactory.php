<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Geofence;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Geofence> */
class GeofenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->city().' depot',
            'type' => 'circle',
            'center_lat' => 25.2,
            'center_lng' => 55.3,
            'radius_m' => 1000,
            'polygon' => null,
            'color' => '#2f7bff',
            'alert_on_enter' => true,
            'alert_on_exit' => true,
            'is_active' => true,
        ];
    }

    /** Square polygon around a point (about ±1.1 km). */
    public function polygon(float $lat = 25.2, float $lng = 55.3): static
    {
        return $this->state(fn () => [
            'type' => 'polygon',
            'center_lat' => null,
            'center_lng' => null,
            'radius_m' => null,
            'polygon' => [[$lat - 0.01, $lng - 0.01], [$lat - 0.01, $lng + 0.01], [$lat + 0.01, $lng + 0.01], [$lat + 0.01, $lng - 0.01]],
        ]);
    }
}
