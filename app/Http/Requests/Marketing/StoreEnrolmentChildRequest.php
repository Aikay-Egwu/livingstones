<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates step 2 of the enrolment wizard: a child added by the parent.
 */
class StoreEnrolmentChildRequest extends FormRequest
{
    /**
     * The parent is authenticated by the route before this request runs.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Child details plus the wizard action (finish or keep adding children).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            // Date of birth must fall within the 5–16 eligibility range.
            'date_of_birth' => [
                'required',
                'date',
                'before_or_equal:'.now()->subYears(5)->toDateString(),
                'after:'.now()->subYears(17)->toDateString(),
            ],
            'whatsapp' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'action' => ['required', Rule::in(['save', 'save_and_add'])],
        ];
    }
}
