<?php

namespace App\Enums;

/**
 * The display state of a student's payment for a billing month.
 *
 * Unlike PaymentStatus, which mirrors a stored payment record, this includes
 * states derived from the calendar such as Expired and Upcoming.
 */
enum MonthlyPaymentStatus: string
{
    case Paid = 'paid';
    case Unpaid = 'unpaid';
    case Expired = 'expired';
    case Pending = 'pending';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case Canceled = 'canceled';
    case Upcoming = 'upcoming';
    case BeforeEnrolment = 'before_enrolment';

    /**
     * Human readable label for display in the admin console.
     */
    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Paid',
            self::Unpaid => 'Unpaid',
            self::Expired => 'Expired',
            self::Pending => 'Pending',
            self::Failed => 'Failed',
            self::Refunded => 'Refunded',
            self::Canceled => 'Canceled',
            self::Upcoming => 'Upcoming',
            self::BeforeEnrolment => 'Before enrolment',
        };
    }

    /**
     * Whether this state means the month has no settled payment.
     */
    public function isOutstanding(): bool
    {
        return match ($this) {
            self::Unpaid, self::Expired, self::Pending, self::Failed => true,
            default => false,
        };
    }
}
