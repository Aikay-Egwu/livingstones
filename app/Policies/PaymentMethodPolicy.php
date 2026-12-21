<?php

namespace App\Policies;

use App\Models\PaymentMethod;
use App\Models\User;

/**
 * Authorises management of a member's saved cards.
 */
class PaymentMethodPolicy
{
    /**
     * A member may only manage cards on their own account.
     */
    public function update(User $user, PaymentMethod $paymentMethod): bool
    {
        return $paymentMethod->user_id === $user->id;
    }

    /**
     * A member may only remove cards on their own account.
     */
    public function delete(User $user, PaymentMethod $paymentMethod): bool
    {
        return $paymentMethod->user_id === $user->id;
    }
}
