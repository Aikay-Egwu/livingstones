<?php

namespace Database\Factories;

use App\Models\MemberApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberApplication>
 */
class MemberApplicationFactory extends Factory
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
            'email' => fake()->safeEmail(),
            'gender' => fake()->randomElement(['male', 'female']),
            'notes' => null,
            'status' => MemberApplication::STATUS_PENDING,
        ];
    }

    /**
     * Mark the application as approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MemberApplication::STATUS_APPROVED,
        ]);
    }
}
