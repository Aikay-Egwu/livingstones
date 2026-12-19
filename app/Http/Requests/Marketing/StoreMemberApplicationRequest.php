<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the public membership application form.
 */
class StoreMemberApplicationRequest extends FormRequest
{
    /**
     * Anyone may submit a membership application.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Required enrolment fields plus the offered age groups and commitments.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'child_full_name' => ['required', 'string', 'max:255'],
            'age_group' => ['required', Rule::in(['5-8', '9-12', '13-16'])],
            'location' => ['required', 'string', 'max:255'],
            'submitted_by_name' => ['required', 'string', 'max:255'],
            'submitter_relationship' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'parent_whatsapp' => ['required', 'string', 'max:32'],
            'child_whatsapp' => ['required', 'string', 'max:32'],
            'commitment' => ['required', Rule::in(['monthly', 'quarterly', 'yearly'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
