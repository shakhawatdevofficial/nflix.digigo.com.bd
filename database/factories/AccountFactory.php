<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lot_number' => 1,
            'userid' => fake()->unique()->safeEmail(),
            'password' => fake()->password(),
            'expires_at' => now()->addMonth(),
            'status' => 'unused',
        ];
    }
}
