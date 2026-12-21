<?php

namespace App\Http\Requests\Admin;

use App\Models\Assessment;
use App\Models\Teaching;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating or updating an assessment, including the deadline rule.
 */
class AssessmentRequest extends FormRequest
{
    /**
     * Only staff and administrators may manage assessments.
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
            // The parent teaching is fixed on create and not editable afterwards.
            'teaching_id' => [
                Rule::requiredIf($this->isMethod('post')),
                'integer',
                'exists:teachings,id',
            ],
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'due_at' => [
                'nullable',
                'date',
                fn (string $attribute, mixed $value, Closure $fail) => $this->guardDeadline($value, $fail),
            ],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * A deadline cannot fall before the teaching it belongs to was published.
     */
    private function guardDeadline(mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $teaching = $this->teaching();

        if ($teaching?->published_at === null) {
            return;
        }

        if (strtotime((string) $value) < $teaching->published_at->getTimestamp()) {
            $fail(__('The deadline cannot be earlier than the lesson publish date.'));
        }
    }

    /**
     * The teaching being scheduled: the bound assessment's, or the submitted id.
     */
    private function teaching(): ?Teaching
    {
        $assessment = $this->route('assessment');

        if ($assessment instanceof Assessment) {
            return $assessment->teaching;
        }

        $id = $this->input('teaching_id');

        return is_numeric($id) ? Teaching::find((int) $id) : null;
    }
}
