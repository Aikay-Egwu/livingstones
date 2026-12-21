<?php

namespace App\Http\Requests\Student;

use App\Models\Assessment;
use App\Support\AssessmentAnswerRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a student's own answers to an assessment.
 */
class AssessmentSubmissionRequest extends FormRequest
{
    /**
     * Any signed-in student may submit an available assessment.
     */
    public function authorize(): bool
    {
        return $this->user('child') !== null;
    }

    /**
     * Reuse the shared per-question answer rules.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $assessment = $this->route('assessment');

        return $assessment instanceof Assessment
            ? AssessmentAnswerRules::for($assessment)
            : ['answers' => ['required', 'array']];
    }
}
