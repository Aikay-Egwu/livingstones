<?php

namespace App\Http\Requests\Marketing;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates step 1 of the enrolment wizard: the parent's account details.
 */
class StoreMemberApplicationRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Anyone may begin an application.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Parent name, email, gender, phone, and a password to secure the account.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules(),
            'gender' => ['required', Rule::in(['male', 'female'])],
            'phone' => ['required', 'string', 'max:32'],
            'password' => $this->passwordRules(),
        ];
    }
}
