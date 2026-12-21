<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\ClassTransitionProposalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A proposed move of a child from one class to another, awaiting review.
 *
 * @property int $id
 * @property int $child_id
 * @property int|null $from_class_id
 * @property int|null $to_class_id
 * @property string $status
 * @property string|null $reason
 * @property int|null $reviewed_by_id
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['child_id', 'from_class_id', 'to_class_id', 'status', 'reason', 'reviewed_by_id', 'reviewed_at'])]
class ClassTransitionProposal extends Model
{
    /** @use HasFactory<ClassTransitionProposalFactory> */
    use Auditable, HasFactory;

    /** Review states a proposal can be in. */
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /**
     * Cast the review timestamp.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The child being moved.
     *
     * @return BelongsTo<Child, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /**
     * The class the child is moving from.
     *
     * @return BelongsTo<ClassRoom, $this>
     */
    public function fromClass(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'from_class_id');
    }

    /**
     * The class the child is being moved into.
     *
     * @return BelongsTo<ClassRoom, $this>
     */
    public function toClass(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'to_class_id');
    }

    /**
     * The reviewer who approved or rejected the proposal.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    /**
     * Whether the proposal is still awaiting review.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Restrict the query to proposals awaiting review.
     *
     * @param  Builder<ClassTransitionProposal>  $query
     * @return Builder<ClassTransitionProposal>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
