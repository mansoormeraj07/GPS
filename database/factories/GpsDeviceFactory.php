<?php

namespace Database\Factories;

use App\Models\GpsDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GpsDevice> */
class GpsDeviceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => null,
            'vehicle_id' => null,
            'imei' => '86'.fake()->unique()->numerify('#############'),
            'model' => 'Teltonika FMB920',
            'protocol' => 'teltonika',
            'status' => 'in_stock',
            'last_seen_at' => null,
            'is_simulated' => true,
            'ingest_token_hash' => hash('sha256', fake()->unique()->sha256()),
        ];
    }
}
