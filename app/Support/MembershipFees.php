<?php

namespace App\Support;

use App\Enums\PaymentStatus;
use App\Models\Setting;
use App\Models\User;

/**
 * Resolves the membership fee owed based on the number of registered children,
 * and compares it with the payments a family has already made.
 */
class MembershipFees
{
    /**
     * The per-child membership fee in minor units (e.g. pence).
     */
    public static function perChildCents(): int
    {
        $stored = Setting::value(Setting::MEMBERSHIP_CHILD_FEE);

        $cents = $stored !== null
            ? (int) $stored
            : (int) config('services.membership.child_fee_cents', 0);

        return max(0, $cents);
    }

    /**
     * Total membership fee owed for the given number of children, in minor units.
     */
    public static function totalCents(int $children): int
    {
        return self::perChildCents() * max(0, $children);
    }

    /**
     * Membership fee summary for a family: what is owed, paid, and outstanding.
     *
     * @return array{
     *     children: int,
     *     per_child: string,
     *     total: string,
     *     paid: string,
     *     outstanding: string,
     *     currency: string,
     *     settled: bool
     * }
     */
    public static function summary(User $user): array
    {
        $children = $user->children()->count();
        $total = self::totalCents($children);
        $paid = (int) $user->childPayments()
            ->where('status', PaymentStatus::Succeeded->value)
            ->sum('amount');

        return [
            'children' => $children,
            'per_child' => self::money(self::perChildCents()),
            'total' => self::money($total),
            'paid' => self::money($paid),
            'outstanding' => self::money(max(0, $total - $paid)),
            'currency' => strtoupper((string) config('services.stripe.currency', 'gbp')),
            'settled' => $paid >= $total,
        ];
    }

    /**
     * Format minor units as a decimal string, e.g. 2000 -> "20.00".
     */
    public static function money(int $cents): string
    {
        return number_format($cents / 100, 2);
    }
}
