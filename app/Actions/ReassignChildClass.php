<?php

namespace App\Actions;

use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\User;
use App\Notifications\ChildClassChangedNotification;
use Illuminate\Validation\ValidationException;

/**
 * Moves a child into a different class, guarding capacity, recording the
 * change on the audit trail, and notifying the parent.
 */
class ReassignChildClass
{
    public function __construct(private readonly RecordAuditLog $audit) {}

    /**
     * Reassign the child, or throw a validation error when the target is invalid.
     */
    public function handle(Child $child, ClassRoom $target, string $reason, ?User $actor = null): void
    {
        if (! $target->is_active) {
            throw ValidationException::withMessages([
                'class_id' => __('That class is not currently running.'),
            ]);
        }

        // Children already enrolled, ignoring this child so a repeat move is a no-op.
        $enrolled = $target->children()->whereKeyNot($child->getKey())->count();

        if ($enrolled >= $target->capacity) {
            throw ValidationException::withMessages([
                'class_id' => __('That class is full (:count/:capacity).', [
                    'count' => $enrolled,
                    'capacity' => $target->capacity,
                ]),
            ]);
        }

        $previous = $child->classRoom;

        $child->update(['class_id' => $target->id]);

        $this->audit->handle('class.transitioned', $child, [
            'from_class_id' => $previous?->id,
            'to_class_id' => $target->id,
            'reason' => $reason,
        ], $actor);

        $child->user?->notify(new ChildClassChangedNotification(
            childName: $child->fullName(),
            fromClassName: $previous?->name,
            toClassName: $target->name,
        ));
    }
}
