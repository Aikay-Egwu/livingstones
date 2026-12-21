<?php

namespace App\Http\Requests\Portal;

use App\Models\Assessment;
use App\Models\Child;
use App\Support\AssessmentAnswerRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a parent's answers to an assessment on behalf of a child.
 *
 * Rules are built per question type so each answer is checked against the
 * shape the question expects (choice index, free text, or a constrained file).
 */
class AssessmentSubmissionRequest extends FormRequest
{
    /**
     * Only the child's owning parent (or staff) may submit answers.
     */
    public function authorize(): bool
    {
        $child = $this->route('child');

        return $this->user() !== null
            && $child instanceof Child
            && $this->user()->can('view', $child);
    }

    /**
     * Build the per-type validation rules for every question.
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
