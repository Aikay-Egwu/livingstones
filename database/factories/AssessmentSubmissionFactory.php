<?php

namespace Database\Factories;

use App\Enums\SubmissionStatus;
use App\Models\Assessment;
use App\Models\AssessmentSubmission;
use App\Models\Child;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentSubmission>
 */
class AssessmentSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assessment_id' => Assessment::factory(),
            'child_id' => Child::factory(),
            'submitted_by_id' => User::factory(),
            'submitted_at' => now(),
            'status' => SubmissionStatus::Submitted,
            'score' => null,
            'graded_by_id' => null,
            'graded_at' => null,
        ];
    }
}
