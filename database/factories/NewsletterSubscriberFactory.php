<?php

namespace Database\Factories;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NewsletterSubscriber>
 */
class NewsletterSubscriberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->optional()->name(),
            'status' => NewsletterSubscriber::STATUS_PENDING,
            'confirmation_token' => Str::random(40),
            'confirmed_at' => null,
            'unsubscribed_at' => null,
        ];
    }

    /**
     * Mark the subscriber as confirmed (double opt-in complete).
     */
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => NewsletterSubscriber::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
    }
}
