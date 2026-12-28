<?php

namespace App\Actions;

use App\Models\Child;
use App\Models\ClassRoom;
use Illuminate\Support\Facades\DB;

/**
 * Records why a child was placed into their class: the automatic age-based
 * recommendation, or an explicit choice (parent adjustment / staff override).
 */
class RecordClassAssignment
{
    public function __construct(
        private readonly ResolveEligibleClasses $eligible,
        private readonly RecordAuditLog $audit,
    ) {}

    /**
     * Write an audit entry describing the class assignment decision.
     */
    public function handle(Child $child, bool $assignWhenMissing = false): void
    {
        if ($child->date_of_birth === null) {
            return;
        }

        $eligible = $this->eligible->handle($child->date_of_birth);
        $recommended = $eligible->first();

        if ($child->class_id === null && $assignWhenMissing) {
            $recommended = DB::transaction(function () use ($child, $eligible): ?ClassRoom {
                foreach ($eligible as $candidate) {
                    $class = ClassRoom::query()->whereKey($candidate->id)->lockForUpdate()->first();

                    if ($class !== null && $class->children()->count() < $class->capacity) {
                        $child->update(['class_id' => $class->id]);

                        return $class;
                    }
                }

                return null;
            });
        }

        if ($child->class_id === null) {
            return;
        }

        $this->audit->handle('class.assigned', $child, [
            'class_id' => $child->class_id,
            'reason' => $recommended?->id === $child->class_id ? 'recommended' : 'overridden',
            'date_of_birth' => $child->date_of_birth->toDateString(),
        ]);
    }
}
