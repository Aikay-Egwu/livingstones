<?php

namespace App\Http\Requests\Portal;

use App\Actions\ResolveEligibleClasses;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a child profile created from the member portal or admin console.
 */
class StoreChildRequest extends FormRequest
{
    /**
     * Only authenticated users reach this request; ownership is enforced by the policy.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            // Date of birth is required and must fall within the 5–16 eligibility range.
            'date_of_birth' => [
                'required',
                'date',
                'before_or_equal:'.now()->subYears(5)->toDateString(),
                'after:'.now()->subYears(17)->toDateString(),
            ],
            'class_id' => [
                'nullable',
                'integer',
                Rule::exists('classes', 'id'),
                // Parents may only pick an age-eligible class; staff may override.
                fn (string $attribute, mixed $value, Closure $fail) => $this->guardEligibility($value, $fail),
            ],
            'whatsapp' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Reject a class the child is not age-eligible for, unless the user is staff.
     */
    private function guardEligibility(mixed $value, Closure $fail): void
    {
        if ($value === null || $this->user()?->canManageContent()) {
            return;
        }

        $dateOfBirth = $this->dateOfBirth();

        if ($dateOfBirth === null) {
            return;
        }

        if (! app(ResolveEligibleClasses::class)->isEligible($dateOfBirth, (int) $value)) {
            $fail(__('Choose a class that matches your child\'s age group.'));
        }
    }

    /**
     * Parse the submitted date of birth into an immutable date.
     */
    private function dateOfBirth(): ?CarbonImmutable
    {
        $value = $this->input('date_of_birth');

        return is_string($value) && $value !== '' ? CarbonImmutable::parse($value) : null;
    }
}
