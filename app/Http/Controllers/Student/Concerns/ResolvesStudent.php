<?php

namespace App\Http\Controllers\Student\Concerns;

use App\Models\Child;
use App\Models\Teaching;
use Illuminate\Http\Request;

/**
 * Helpers shared by the student-area controllers: resolving the signed-in
 * student and shaping the summary sent to the frontend.
 */
trait ResolvesStudent
{
    /**
     * The authenticated student for the current request.
     */
    protected function student(Request $request): Child
    {
        /** @var Child $child */
        $child = $request->user('child');

        return $child;
    }

    /**
     * Shape the student summary shared with the frontend shell.
     *
     * @return array{id: int, name: string, age_group: string, class_name: string|null}
     */
    protected function studentSummary(Child $child): array
    {
        $child->loadMissing('classRoom:id,name');

        return [
            'id' => $child->id,
            'name' => $child->fullName(),
            'age_group' => $child->age_group,
            'class_name' => $child->classRoom?->name,
        ];
    }

    /**
     * Ensure a teaching is published and delivered to the student's class.
     */
    protected function ensureTeachingAvailable(Child $child, Teaching $teaching): void
    {
        $delivered = $child->class_id !== null
            && $teaching->classRooms()->whereKey($child->class_id)->exists();

        abort_unless($delivered && $teaching->published_at !== null && $teaching->published_at->isPast(), 404);
    }
}
