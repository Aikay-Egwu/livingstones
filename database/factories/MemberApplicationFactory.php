<?php

namespace Database\Factories;

use App\Models\MemberApplication;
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
            'child_full_name' => fake()->name(),
            'age_group' => fake()->randomElement(['5-8', '9-12', '13-16']),
            'location' => fake()->city(),
            'submitted_by_name' => fake()->name(),
            'submitter_relationship' => fake()->randomElement(['Parent', 'Guardian', 'Carer']),
            'email' => fake()->safeEmail(),
            'parent_whatsapp' => fake()->phoneNumber(),
            'child_whatsapp' => fake()->phoneNumber(),
            'commitment' => fake()->randomElement(['monthly', 'quarterly', 'yearly']),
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
