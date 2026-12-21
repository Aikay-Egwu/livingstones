<?php

namespace App\Http\Requests\Portal;

use App\Models\Child;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a parent toggling a habit mark on their child's tracker.
 */
class HabitMarkRequest extends FormRequest
{
    /**
     * Only the child's owning parent (or staff) may mark a habit.
     */
    public function authorize(): bool
    {
        $child = $this->route('child');

        return $this->user() !== null
            && $child instanceof Child
            && $this->user()->can('view', $child);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'habit_id' => ['required', 'integer', Rule::exists('habits', 'id')],
            'date' => ['required', 'date'],
        ];
    }
}
