<?php

namespace App\Http\Requests\Admin;

use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates an invitation to provision a staff or administrator account.
 */
class StoreTeamMemberRequest extends FormRequest
{
    use ProfileValidationRules;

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
            ...$this->profileRules(),
            // Only provisionable roles may be assigned here; parents self-register.
            'role' => ['required', Rule::in([Role::Staff->value, Role::Admin->value])],
        ];
    }
}
