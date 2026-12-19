<?php

namespace App\Http\Requests\Marketing;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the newsletter subscription form.
 */
class StoreNewsletterSubscriberRequest extends FormRequest
{
    /**
     * Anyone may subscribe to the newsletter.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
        ];
    }
}
