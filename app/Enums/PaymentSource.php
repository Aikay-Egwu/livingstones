<?php

namespace App\Enums;

/**
 * Where a child payment was recorded.
 */
enum PaymentSource: string
{
    case Stripe = 'stripe';
    case Manual = 'manual';

    /**
     * Human readable label for display in the admin console.
     */
    public function label(): string
    {
        return match ($this) {
            self::Stripe => 'Stripe',
            self::Manual => 'Manual entry',
        };
    }
}
