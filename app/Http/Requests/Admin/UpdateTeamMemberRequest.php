<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a role change for an existing team member.
 */
class UpdateTeamMemberRequest extends FormRequest
{
    /**
     * Only administrators reach this request; the route enforces the gate.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-admins');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in([Role::Staff->value, Role::Admin->value])],
        ];
    }
}
