<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a manual class reassignment performed by staff.
 */
class ReassignChildClassRequest extends FormRequest
{
    /**
     * Only staff and administrators may reassign a child's class.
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
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
        ];
    }
}
