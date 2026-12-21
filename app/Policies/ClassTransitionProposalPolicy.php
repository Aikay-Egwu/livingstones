<?php

namespace App\Policies;

use App\Models\ClassTransitionProposal;
use App\Models\User;

/**
 * Authorises review of class transition proposals: any staff member or administrator.
 */
class ClassTransitionProposalPolicy
{
    /**
     * Staff and administrators may view the review queue.
     */
    public function viewAny(User $user): bool
    {
        return $user->canManageContent();
    }

    /**
     * Staff and administrators may approve or reject a proposal.
     */
    public function review(User $user, ClassTransitionProposal $proposal): bool
    {
        return $user->canManageContent();
    }
}
