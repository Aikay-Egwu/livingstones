<?php

namespace App\Actions;

use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\ClassTransitionProposal;
use Illuminate\Support\Collection;

/**
 * Builds class transition proposals for children who have outgrown their
 * current class. Proposals are reviewed by staff; nothing is moved automatically.
 */
class ProposeClassTransitions
{
    public function __construct(private readonly ResolveEligibleClasses $eligible) {}

    /**
     * Create a pending proposal for each aged-out child, returning how many
     * were created. Children already covered by a pending proposal are skipped.
     */
    public function handle(): int
    {
        $created = 0;

        Child::query()
            ->whereNotNull('class_id')
            ->whereNotNull('date_of_birth')
            ->with('classRoom')
            ->chunkById(200, function (Collection $children) use (&$created): void {
                foreach ($children as $child) {
                    if ($this->propose($child)) {
                        $created++;
                    }
                }
            });

        return $created;
    }

    /**
     * Propose a move for a single child when they have outgrown their class.
     */
    private function propose(Child $child): bool
    {
        $current = $child->classRoom;

        // Only children who have aged past their current class are considered.
        if ($current === null || $child->date_of_birth === null || $child->date_of_birth->age <= $current->max_age) {
            return false;
        }

        $replacement = $this->eligible->handle($child->date_of_birth)
            ->first(fn (ClassRoom $class) => $class->id !== $current->id);

        if ($replacement === null) {
            return false;
        }

        $alreadyPending = ClassTransitionProposal::query()
            ->where('child_id', $child->id)
            ->pending()
            ->exists();

        if ($alreadyPending) {
            return false;
        }

        ClassTransitionProposal::create([
            'child_id' => $child->id,
            'from_class_id' => $current->id,
            'to_class_id' => $replacement->id,
            'status' => ClassTransitionProposal::STATUS_PENDING,
            'reason' => 'aged_out',
        ]);

        return true;
    }
}
