<?php

namespace App\Enums;

/**
 * Account roles used for authorization across the platform.
 */
enum Role: string
{
    case Parent = 'parent';
    case Staff = 'staff';
    case Admin = 'admin';

    /**
     * Human readable label for display in the admin console.
     */
    public function label(): string
    {
        return match ($this) {
            self::Parent => 'Parent',
            self::Staff => 'Staff',
            self::Admin => 'Administrator',
        };
    }

    /**
     * Roles allowed to manage content and member data.
     */
    public function canManage(): bool
    {
        return $this !== self::Parent;
    }
}
