<?php

namespace App\Actions;

use App\Models\ClassRoom;
use Illuminate\Validation\ValidationException;

/**
 * Guards that no two active classes cover an overlapping age range, so every
 * child maps to a single eligible class.
 */
class EnsureNoAgeOverlap
{
    /**
     * Throw a validation error when the given range intersects an active class.
     */
    public function handle(int $minAge, int $maxAge, ?ClassRoom $ignore = null): void
    {
        $conflict = ClassRoom::query()
            ->active()
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->where('min_age', '<=', $maxAge)
            ->where('max_age', '>=', $minAge)
            ->first();

        if ($conflict === null) {
            return;
        }

        throw ValidationException::withMessages([
            'min_age' => __('This age range overlaps the active class ":name" (:min–:max).', [
                'name' => $conflict->name,
                'min' => $conflict->min_age,
                'max' => $conflict->max_age,
            ]),
        ]);
    }
}
