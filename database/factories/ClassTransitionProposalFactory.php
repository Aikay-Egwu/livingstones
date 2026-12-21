<?php

namespace Database\Factories;

use App\Models\Child;
use App\Models\ClassTransitionProposal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassTransitionProposal>
 */
class ClassTransitionProposalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'child_id' => Child::factory(),
            'from_class_id' => null,
            'to_class_id' => null,
            'status' => ClassTransitionProposal::STATUS_PENDING,
            'reason' => 'aged_out',
            'reviewed_by_id' => null,
            'reviewed_at' => null,
        ];
    }

    /**
     * Indicate that the proposal has been reviewed.
     */
    public function reviewed(string $status = ClassTransitionProposal::STATUS_APPROVED): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'reviewed_at' => now(),
        ]);
    }
}
