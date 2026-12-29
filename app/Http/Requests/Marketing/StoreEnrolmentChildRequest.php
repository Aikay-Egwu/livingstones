<?php

namespace App\Http\Requests\Marketing;

use App\Models\Child;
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
            // Date of birth must fall within the entry age range.
            'date_of_birth' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.Child::dateOfBirthBounds()['max'],
                'after_or_equal:'.Child::dateOfBirthBounds()['min'],
            ],
            'whatsapp' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'action' => ['required', Rule::in(['save', 'save_and_add'])],
        ];
    }
}
