<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\User;

/**
 * Authorises access to a child profile: the owning parent or any staff member.
 */
class ChildPolicy
{
    /**
     * Staff and administrators can view any child; parents only their own.
     */
    public function view(User $user, Child $child): bool
    {
        return $user->canManageContent() || $child->user_id === $user->id;
    }

    /**
     * Parents may create children on their own account; staff and administrators
     * may create a child under any parent account.
     */
    public function create(User $user, ?User $parent = null): bool
    {
        return $user->canManageContent() || $parent === null || $parent->id === $user->id;
    }

    /**
     * The owning parent, or staff and administrators, may modify a child profile.
     */
    public function update(User $user, Child $child): bool
    {
        return $user->canManageContent() || $child->user_id === $user->id;
    }

    /**
     * The owning parent, or staff and administrators, may remove a child profile.
     */
    public function delete(User $user, Child $child): bool
    {
        return $user->canManageContent() || $child->user_id === $user->id;
    }
}
