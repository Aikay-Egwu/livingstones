<?php

namespace App\Http\Requests\Admin;

use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a manually added newsletter subscriber.
 */
class StoreNewsletterSubscriberRequest extends FormRequest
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
            'email' => ['required', 'email', 'max:255', 'unique:newsletter_subscribers,email'],
            'name' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'status' => ['nullable', Rule::in(NewsletterSubscriber::STATUSES)],
        ];
    }
}
