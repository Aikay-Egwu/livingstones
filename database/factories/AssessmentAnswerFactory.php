<?php

namespace Database\Factories;

use App\Models\AssessmentAnswer;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentAnswer>
 */
class AssessmentAnswerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assessment_submission_id' => AssessmentSubmission::factory(),
            'assessment_question_id' => AssessmentQuestion::factory(),
            'answer_text' => fake()->sentence(),
            'selected_option' => null,
            'file_path' => null,
        ];
    }
}
