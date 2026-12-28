<?php

namespace App\Support;

use App\Enums\PaymentStatus;
use App\Models\Child;
use App\Models\Setting;
use App\Models\User;

/**
 * Resolves the membership fee owed based on the registered children's classes,
 * and compares it with the payments a family has already made.
 */
class MembershipFees
{
    /**
     * The fallback monthly fee in minor units (e.g. pence).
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
     * The assigned class sets the monthly fee; unassigned children use the default.
     */
    public static function forChild(Child $child): int
    {
        return $child->classRoom?->feeCents() ?? self::perChildCents();
    }

    /**
     * Membership fee summary for a family: what is owed, paid, and outstanding.
     *
     * @return array{
     *     children: int,
     *     per_child: string,
     *     fees: array<int, array{name: string, class: string|null, amount: string}>,
     *     total: string,
     *     paid: string,
     *     outstanding: string,
     *     currency: string,
     *     settled: bool
     * }
     */
    public static function summary(User $user): array
    {
        $children = $user->children()->with('classRoom')->orderBy('first_name')->get();
        $fees = $children->map(fn (Child $child): array => [
            'name' => $child->fullName(),
            'class' => $child->classRoom?->name,
            'amount' => self::money(self::forChild($child)),
        ])->all();
        $total = $children->sum(fn (Child $child): int => self::forChild($child));
        $paid = (int) $user->childPayments()
            ->where('status', PaymentStatus::Succeeded->value)
            ->sum('amount');

        return [
            'children' => $children->count(),
            'per_child' => self::money(self::perChildCents()),
            'fees' => $fees,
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
        return number_format($cents / 100, 2, '.', '');
    }
}
