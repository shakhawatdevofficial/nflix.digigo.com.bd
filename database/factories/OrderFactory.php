<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('017########'),
            'coupon_code' => fake()->unique()->numerify('###########'),
            'status' => 'processing',
        ];
    }

    /**
     * Indicate that the order existed before automatic delivery was introduced.
     */
    public function withoutAutoDelivery(): static
    {
        return $this->state(['auto_deliver' => false]);
    }

    /**
     * Indicate that the delivery email could not be sent.
     */
    public function deliveryFailed(): static
    {
        return $this->state(['delivery_failed_at' => now()]);
    }
}
