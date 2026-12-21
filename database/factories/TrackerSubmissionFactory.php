<?php

namespace Database\Factories;

use App\Models\Child;
use App\Models\TrackerSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrackerSubmission>
 */
class TrackerSubmissionFactory extends Factory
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
            'submitted_by_id' => User::factory(),
            'month' => now()->format('Y-m'),
            'photo_path' => 'tracker-submissions/'.fake()->uuid().'.jpg',
            'submitted_at' => now(),
        ];
    }
}
