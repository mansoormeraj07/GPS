<?php

namespace Database\Factories;

use App\Models\DeviceModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DeviceModel> */
class DeviceModelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'brand' => 'Teltonika',
            'model' => 'FMB'.fake()->unique()->numberBetween(100, 999),
            'protocol' => 'teltonika',
            'report_interval_s' => 30,
        ];
    }
}
