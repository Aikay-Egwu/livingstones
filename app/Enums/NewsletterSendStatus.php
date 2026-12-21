<?php

namespace App\Enums;

/**
 * Delivery lifecycle of a single newsletter send to one subscriber.
 */
enum NewsletterSendStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';

    /**
     * Human readable label for the admin console.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Sent => 'Sent',
            self::Failed => 'Failed',
        };
    }
}
