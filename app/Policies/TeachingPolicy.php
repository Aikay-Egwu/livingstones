<?php

namespace App\Policies;

use App\Models\Teaching;
use App\Models\User;

/**
 * Authorises access to the restricted (member-only) lesson content of a teaching.
 */
class TeachingPolicy
{
    /**
     * Any signed-in member may open the full lesson; the route already
     * requires an authenticated, verified account.
     */
    public function viewRestricted(User $user, Teaching $teaching): bool
    {
        return true;
    }
}
