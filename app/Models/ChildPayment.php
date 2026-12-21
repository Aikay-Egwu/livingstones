<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use Database\Factories\ChildPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A per-child payment (one-time gift or monthly commitment) mirrored from Stripe.
 *
 * @property int $id
 * @property int $child_id
 * @property int $user_id
 * @property int $amount
 * @property string $currency
 * @property PaymentType $type
 * @property PaymentStatus $status
 * @property string|null $stripe_payment_intent_id
 * @property string|null $stripe_subscription_id
 * @property Carbon|null $paid_at
 * @property string|null $receipt_url
 * @property Carbon|null $reminded_at
 */
#[Fillable([
    'child_id', 'user_id', 'amount', 'currency', 'type', 'status',
    'stripe_payment_intent_id', 'stripe_subscription_id', 'paid_at',
    'receipt_url', 'reminded_at',
])]
class ChildPayment extends Model
{
    /** @use HasFactory<ChildPaymentFactory> */
    use HasFactory;

    /**
     * Cast the enums and timestamps.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PaymentType::class,
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    /**
     * The child this payment is for.
     *
     * @return BelongsTo<Child, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /**
     * The parent who made the payment.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Amount formatted as a decimal string, e.g. "20.00".
     */
    public function formattedAmount(): string
    {
        return number_format($this->amount / 100, 2);
    }
}
