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

    /**
     * Whether the role is staff-level (used for class management).
     */
    public function isStaff(): bool
    {
        return $this === self::Staff;
    }

    /**
     * Whether the role is administrator-level (used for account management).
     */
    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }
}
