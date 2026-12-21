<?php

namespace App\Http\Requests\Admin;

use App\Enums\QuestionType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates an assessment question with rules that depend on the question type.
 */
class AssessmentQuestionRequest extends FormRequest
{
    /**
     * Only staff and administrators may manage questions.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->canManageContent();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(QuestionType::class)],
            'prompt' => ['required', 'string', 'max:2000'],
            'points' => ['required', 'integer', 'min:1', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],

            // Multiple choice: at least two choices and a valid correct index.
            'options' => ['nullable', 'array'],
            'options.choices' => ['required_if:type,'.QuestionType::MultipleChoice->value, 'array', 'min:2'],
            'options.choices.*' => ['required', 'string', 'max:255'],
            'options.correct' => [
                'required_if:type,'.QuestionType::MultipleChoice->value,
                'integer',
                'min:0',
                fn (string $attribute, mixed $value, Closure $fail) => $this->guardCorrectIndex($value, $fail),
            ],

            // File upload: require an explicit size cap and accepted types.
            'max_file_kb' => ['required_if:type,'.QuestionType::FileUpload->value, 'nullable', 'integer', 'between:1,10240'],
            'accepted_types' => ['required_if:type,'.QuestionType::FileUpload->value, 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The correct answer index must point at an existing choice.
     */
    private function guardCorrectIndex(mixed $value, Closure $fail): void
    {
        if ($this->input('type') !== QuestionType::MultipleChoice->value) {
            return;
        }

        $choices = $this->input('options.choices');

        if (! is_array($choices) || ! is_numeric($value) || (int) $value >= count($choices)) {
            $fail(__('Choose which option is the correct answer.'));
        }
    }
}
