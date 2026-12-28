<?php

namespace App\Actions;

use App\Models\Child;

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

        $recommended = $this->eligible->recommended($child->date_of_birth);

        if ($child->class_id === null && $assignWhenMissing && $recommended !== null) {
            $child->update(['class_id' => $recommended->id]);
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
