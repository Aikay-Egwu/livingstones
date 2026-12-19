<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member's Stripe membership subscription, mirrored locally for fast reads.
 *
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $stripe_id
 * @property string $stripe_status
 * @property string|null $stripe_price
 * @property int $quantity
 * @property Carbon|null $ends_at
 */
#[Fillable(['user_id', 'type', 'stripe_id', 'stripe_status', 'stripe_price', 'quantity', 'ends_at'])]
class Subscription extends Model
{
    /** Stripe statuses that count as a live membership. */
    private const ACTIVE_STATUSES = ['active', 'trialing'];

    /**
     * Cast the cancellation timestamp.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ends_at' => 'datetime',
        ];
    }

    /**
     * The member this subscription belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Whether the membership is currently active.
     */
    public function isActive(): bool
    {
        return in_array($this->stripe_status, self::ACTIVE_STATUSES, true)
            && (is_null($this->ends_at) || $this->ends_at->isFuture());
    }
}
