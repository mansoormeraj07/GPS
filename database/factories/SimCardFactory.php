<?php

namespace Database\Factories;

use App\Models\SimCard;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SimCard> */
class SimCardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'phone_number' => '+9715'.fake()->unique()->numerify('########'),
            'iccid' => '8997101'.fake()->unique()->numerify('############'),
            'provider' => fake()->randomElement(['e& (Etisalat)', 'du']),
            'apn' => 'internet',
            'status' => 'active',
        ];
    }
}
