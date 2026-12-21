<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates edits to a draft newsletter campaign.
 */
class UpdateNewsletterCampaignRequest extends FormRequest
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
            'subject' => ['sometimes', 'required', 'string', 'max:255'],
            'preview_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'body' => ['sometimes', 'required', 'string'],
            'segment_id' => ['sometimes', 'nullable', 'integer', 'exists:newsletter_segments,id'],
        ];
    }
}
