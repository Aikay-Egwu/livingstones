<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentQuestion>
 */
class AssessmentQuestionFactory extends Factory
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
            'type' => QuestionType::ShortAnswer,
            'prompt' => fake()->sentence().'?',
            'points' => fake()->numberBetween(1, 10),
            'options' => null,
            'sort_order' => 0,
            'max_file_kb' => null,
            'accepted_types' => null,
        ];
    }

    /**
     * A multiple choice question with two choices and a correct answer.
     */
    public function multipleChoice(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => QuestionType::MultipleChoice,
            'options' => ['choices' => ['First', 'Second'], 'correct' => 0],
            'points' => 1,
        ]);
    }

    /**
     * A file upload question with size and type constraints.
     */
    public function fileUpload(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => QuestionType::FileUpload,
            'options' => null,
            'max_file_kb' => 2048,
            'accepted_types' => 'pdf,docx',
        ]);
    }
}
