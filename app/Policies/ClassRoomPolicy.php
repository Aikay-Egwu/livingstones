<?php

namespace App\Policies;

use App\Models\ClassRoom;
use App\Models\User;

/**
 * Authorises class management: any staff member or administrator.
 */
class ClassRoomPolicy
{
    /**
     * Staff and administrators may list classes.
     */
    public function viewAny(User $user): bool
    {
        return $user->canManageContent();
    }

    /**
     * Staff and administrators may view a class.
     */
    public function view(User $user, ClassRoom $classRoom): bool
    {
        return $user->canManageContent();
    }

    /**
     * Staff and administrators may create classes.
     */
    public function create(User $user): bool
    {
        return $user->canManageContent();
    }

    /**
     * Staff and administrators may edit classes.
     */
    public function update(User $user, ClassRoom $classRoom): bool
    {
        return $user->canManageContent();
    }

    /**
     * Staff and administrators may delete classes.
     */
    public function delete(User $user, ClassRoom $classRoom): bool
    {
        return $user->canManageContent();
    }
}
