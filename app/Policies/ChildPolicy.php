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
     * Only the owning parent may create children under their own account.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Only the owning parent may modify their child's profile.
     */
    public function update(User $user, Child $child): bool
    {
        return $child->user_id === $user->id;
    }

    /**
     * Only the owning parent may remove their child's profile.
     */
    public function delete(User $user, Child $child): bool
    {
        return $child->user_id === $user->id;
    }
}
