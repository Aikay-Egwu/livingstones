<?php

namespace Database\Factories;

use App\Models\AcademicRecord;
use App\Models\Child;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicRecord>
 */
class AcademicRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'child_id' => Child::factory(),
            'assessment_submission_id' => null,
            'title' => fake()->sentence(4),
            'summary' => fake()->sentence(8),
            'recorded_on' => now()->toDateString(),
        ];
    }
}
