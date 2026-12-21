<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates edits to a subscriber segment.
 */
class UpdateNewsletterSegmentRequest extends FormRequest
{
    /**
     * Only staff and administrators reach this request; the route enforces it.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-content');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'tag' => ['sometimes', 'nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'nullable', Rule::in(NewsletterSubscriber::STATUSES)],
            'role' => ['sometimes', 'nullable', Rule::in(array_map(fn (Role $role) => $role->value, Role::cases()))],
        ];
    }
}
