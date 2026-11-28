<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * REPLACES Laravel's default UserFactory.
 * Default: an active Company Admin of a new company. Use ->superAdmin(), ->operator(), ->viewer().
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123'),
            'remember_token' => Str::random(10),
            'role' => Role::CompanyAdmin,
            'company_id' => Company::factory(),
            'is_active' => true,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(['role' => Role::SuperAdmin, 'company_id' => null]);
    }

    public function operator(): static
    {
        return $this->state(['role' => Role::Operator]);
    }

    public function viewer(): static
    {
        return $this->state(['role' => Role::Viewer]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}
