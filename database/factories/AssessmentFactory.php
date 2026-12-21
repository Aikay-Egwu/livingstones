<?php

namespace Database\Factories;

use App\Models\Assessment;
use App\Models\Teaching;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teaching_id' => Teaching::factory(),
            'title' => fake()->sentence(3),
            'instructions' => fake()->sentence(10),
            'due_at' => now()->addWeek(),
            'is_published' => false,
        ];
    }

    /**
     * Indicate that the assessment is published to parents.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => true,
        ]);
    }
}
