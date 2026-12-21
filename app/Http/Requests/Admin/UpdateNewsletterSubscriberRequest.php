<?php

namespace App\Http\Requests\Admin;

use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates edits to an existing newsletter subscriber.
 */
class UpdateNewsletterSubscriberRequest extends FormRequest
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
        $subscriber = $this->route('subscriber');

        return [
            'email' => [
                'sometimes', 'email', 'max:255',
                Rule::unique('newsletter_subscribers', 'email')->ignore($subscriber instanceof NewsletterSubscriber ? $subscriber->id : null),
            ],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'tags' => ['sometimes', 'nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'status' => ['sometimes', Rule::in(NewsletterSubscriber::STATUSES)],
        ];
    }
}
