<?php

namespace App\Actions;

use App\Models\Child;
use App\Models\TrackerSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Stores (or replaces) a parent's monthly tracker photo on the private disk.
 * One submission is kept per child per month.
 */
class StoreTrackerSubmission
{
    /**
     * Persist the tracker photo, replacing any existing submission for the month.
     */
    public function handle(Child $child, User $parent, string $month, UploadedFile $photo): TrackerSubmission
    {
        $path = $photo->store("tracker-submissions/{$child->id}", 'local');

        if ($path === false) {
            throw ValidationException::withMessages([
                'photo' => __('The photo could not be stored.'),
            ]);
        }

        return DB::transaction(function () use ($child, $parent, $month, $path): TrackerSubmission {
            $existing = $child->trackerSubmissions()->where('month', $month)->first();

            // Remove the superseded photo so the private disk is not left behind.
            if ($existing !== null) {
                Storage::disk('local')->delete($existing->photo_path);
            }

            return $child->trackerSubmissions()->updateOrCreate(
                ['month' => $month],
                [
                    'submitted_by_id' => $parent->id,
                    'photo_path' => $path,
                    'submitted_at' => now(),
                ],
            );
        });
    }
}
