<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement(['monthly', 'quarterly', 'yearly']),
            'stripe_id' => 'sub_'.fake()->unique()->lexify('????????????'),
            'stripe_status' => 'active',
            'stripe_price' => 'price_'.fake()->lexify('????????????'),
            'quantity' => 1,
            'ends_at' => null,
        ];
    }
}
