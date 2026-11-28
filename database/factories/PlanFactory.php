<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plan> */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        $code = 'plan-'.fake()->unique()->numberBetween(1000, 999999);

        return [
            'code' => $code,
            'name' => ucfirst(fake()->word()).' plan',
            'price_monthly' => 199,
            'price_yearly' => 1990,
            'currency' => 'AED',
            'max_vehicles' => 10,
            'max_users' => 5,
            'history_days' => 90,
            'is_trial' => false,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
