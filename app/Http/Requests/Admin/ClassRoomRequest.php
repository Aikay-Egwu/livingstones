<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates class creation and editing, including age range and schedule shape.
 */
class ClassRoomRequest extends FormRequest
{
    /** The weekdays accepted in a class schedule. */
    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    /**
     * Only staff and administrators reach this request; the route enforces the gate.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-classes');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // Age bounds must sit inside the ministry 5–16 range and stay ordered.
            'min_age' => ['required', 'integer', 'min:5', 'max:16', 'lte:max_age'],
            'max_age' => ['required', 'integer', 'min:5', 'max:16', 'gte:min_age'],
            'fees' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            // A teacher must be an existing staff or administrator account.
            'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', ['staff', 'admin'])],
            'schedule' => ['nullable', 'array'],
            'schedule.*.day' => ['required', Rule::in(self::DAYS)],
            'schedule.*.start_time' => ['required', 'date_format:H:i'],
            'schedule.*.end_time' => ['required', 'date_format:H:i'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }
}
