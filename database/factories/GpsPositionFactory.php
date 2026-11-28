<?php

namespace Database\Factories;

use App\Models\GpsPosition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Always use with an existing device/vehicle:
 *   GpsPosition::factory()->create(['company_id' => ..., 'gps_device_id' => ..., 'vehicle_id' => ...]);
 *
 * @extends Factory<GpsPosition>
 */
class GpsPositionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'recorded_at' => now()->subMinutes(fake()->unique()->numberBetween(1, 50000)),
            'received_at' => now(),
            'latitude' => fake()->latitude(24.95, 25.35),
            'longitude' => fake()->longitude(55.05, 55.55),
            'speed_kmh' => fake()->numberBetween(0, 110),
            'heading' => fake()->numberBetween(0, 359),
            'satellites' => fake()->numberBetween(6, 14),
            'ignition' => true,
            'source' => 'simulated',
        ];
    }
}
