<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Driver> */
class DriverFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->name(),
            'phone' => '+9715'.fake()->numerify('########'),
            'license_no' => fake()->unique()->numerify('DL-#######'),
            'license_expiry' => now()->addMonths(fake()->numberBetween(1, 36))->toDateString(),
            'status' => 'active',
        ];
    }
}
