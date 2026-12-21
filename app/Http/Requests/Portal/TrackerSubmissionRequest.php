<?php

namespace App\Http\Requests\Portal;

use App\Models\Child;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Validates a parent's monthly tracker photo upload.
 */
class TrackerSubmissionRequest extends FormRequest
{
    /**
     * Only the child's owning parent (or staff) may upload a tracker.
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
            'month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            // `image` sniffs the real content type; mimes narrows the accepted formats.
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * The validated photo, narrowed for static analysis.
     */
    public function photo(): UploadedFile
    {
        /** @var UploadedFile $file */
        $file = $this->file('photo');

        return $file;
    }
}
