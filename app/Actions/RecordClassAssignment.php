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
    public function handle(Child $child): void
    {
        if ($child->class_id === null || $child->date_of_birth === null) {
            return;
        }

        $recommended = $this->eligible->recommended($child->date_of_birth);

        $this->audit->handle('class.assigned', $child, [
            'class_id' => $child->class_id,
            'reason' => $recommended?->id === $child->class_id ? 'recommended' : 'overridden',
            'date_of_birth' => $child->date_of_birth->toDateString(),
        ]);
    }
}
