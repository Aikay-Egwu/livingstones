<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a newly composed newsletter campaign.
 */
class StoreNewsletterCampaignRequest extends FormRequest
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
            'subject' => ['required', 'string', 'max:255'],
            'preview_text' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'segment_id' => ['nullable', 'integer', 'exists:newsletter_segments,id'],
        ];
    }
}
