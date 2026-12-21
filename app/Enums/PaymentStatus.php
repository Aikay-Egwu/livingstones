<?php

namespace App\Enums;

/**
 * Lifecycle states of a child's payment as mirrored from Stripe.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case Canceled = 'canceled';

    /**
     * Human readable label for display in the portal and admin console.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Succeeded => 'Succeeded',
            self::Failed => 'Failed',
            self::Refunded => 'Refunded',
            self::Canceled => 'Canceled',
        };
    }

    /**
     * Whether the payment has been fully collected.
     */
    public function isSettled(): bool
    {
        return $this === self::Succeeded;
    }
}
