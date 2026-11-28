<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Vehicle> */
class VehicleFactory extends Factory
{
    public function definition(): array
    {
        $models = [['Isuzu', 'NPR', 'truck'], ['Mitsubishi', 'Canter', 'truck'], ['Toyota', 'Hiace', 'van'], ['Nissan', 'Urvan', 'van'], ['Toyota', 'Hilux', 'car']];
        [$make, $model, $type] = fake()->randomElement($models);

        return [
            'company_id' => Company::factory(),
            'registration_no' => 'DXB '.fake()->randomElement(['A', 'B', 'C', 'D', 'K', 'L', 'M']).' '.fake()->unique()->numberBetween(10000, 99999),
            'name' => $model.' '.fake()->numberBetween(1, 99),
            'make' => $make,
            'model' => $model,
            'year' => fake()->numberBetween(2018, 2026),
            'type' => $type,
            'status' => 'active',
            'speed_limit_kmh' => 120,
        ];
    }
}
