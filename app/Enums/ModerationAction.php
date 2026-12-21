<?php

namespace App\Enums;

/**
 * The moderation decisions an administrator can take against an account.
 */
enum ModerationAction: string
{
    case Suspend = 'suspend';
    case Close = 'close';
    case Reinstate = 'reinstate';

    /**
     * Human readable label for display in the admin console.
     */
    public function label(): string
    {
        return match ($this) {
            self::Suspend => 'Suspended',
            self::Close => 'Closed',
            self::Reinstate => 'Reinstated',
        };
    }
}
