<?php

namespace App\Enums;

/**
 * How a child's payment recurs.
 */
enum PaymentType: string
{
    case OneTime = 'one_time';
    case Recurring = 'recurring';

    /**
     * Human readable label for display in the portal and admin console.
     */
    public function label(): string
    {
        return match ($this) {
            self::OneTime => 'One-time',
            self::Recurring => 'Monthly',
        };
    }
}
