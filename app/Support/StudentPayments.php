<?php

namespace App\Support;

use App\Enums\MonthlyPaymentStatus;
use App\Enums\PaymentSource;
use App\Enums\PaymentStatus;
use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\PaymentReminder;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Derives a student's monthly payment state from calendar and payment records.
 */
class StudentPayments
{
    public const MONTH_PATTERN = '/^\d{4}-(0[1-9]|1[0-2])$/';

    /**
     * Resolve a "YYYY-MM" value, falling back to the current month when it is
     * missing or malformed.
     */
    public static function resolveMonth(?string $value): CarbonImmutable
    {
        if (is_string($value) && preg_match(self::MONTH_PATTERN, $value) === 1) {
            return CarbonImmutable::parse($value.'-01')->startOfMonth();
        }

        return CarbonImmutable::now()->startOfMonth();
    }

    /**
     * Parse a validated "YYYY-MM" value into the first day of that month.
     */
    public static function parseMonth(string $value): CarbonImmutable
    {
        if (preg_match(self::MONTH_PATTERN, $value) !== 1) {
            throw new InvalidArgumentException('Billing month must use YYYY-MM format.');
        }

        return CarbonImmutable::parse($value.'-01')->startOfMonth();
    }

    /**
     * The payment state for one child in one billing month.
     */
    public static function state(
        Child $child,
        CarbonImmutable $month,
        ?ChildPayment $payment,
    ): MonthlyPaymentStatus {
        if ($payment !== null) {
            return match ($payment->status) {
                PaymentStatus::Succeeded => MonthlyPaymentStatus::Paid,
                PaymentStatus::Pending => MonthlyPaymentStatus::Pending,
                PaymentStatus::Failed => MonthlyPaymentStatus::Failed,
                PaymentStatus::Refunded => MonthlyPaymentStatus::Refunded,
                PaymentStatus::Canceled => MonthlyPaymentStatus::Canceled,
            };
        }

        $currentMonth = CarbonImmutable::now()->startOfMonth();
        $enrolmentMonth = $child->created_at?->toImmutable()->startOfMonth();

        if ($enrolmentMonth !== null && $month->lt($enrolmentMonth)) {
            return MonthlyPaymentStatus::BeforeEnrolment;
        }

        if ($month->gt($currentMonth)) {
            return MonthlyPaymentStatus::Upcoming;
        }

        if ($month->lt($currentMonth)) {
            return MonthlyPaymentStatus::Expired;
        }

        return MonthlyPaymentStatus::Unpaid;
    }

    /**
     * Shape the payment state for the admin student detail screen.
     *
     * @return array{
     *     billing_month: string,
     *     month_label: string,
     *     status: string,
     *     status_label: string,
     *     amount: string,
     *     amount_cents: int,
     *     currency: string,
     *     paid_at: string|null,
     *     source: string|null,
     *     source_label: string|null,
     *     recorded_by: string|null,
     *     note: string|null,
     *     reminder_sent_at: string|null,
     *     has_record: bool,
     *     editable: bool
     * }
     */
    public static function present(
        Child $child,
        CarbonImmutable $month,
        ?ChildPayment $payment,
        ?PaymentReminder $reminder = null,
    ): array {
        $state = self::state($child, $month, $payment);
        $source = $payment?->source;
        $amountCents = $payment !== null ? $payment->amount : MembershipFees::forChild($child);
        $currency = $payment !== null
            ? $payment->currency
            : (string) config('services.stripe.currency', 'gbp');
        $remindedAt = $reminder !== null ? $reminder->sent_at : $payment?->reminded_at;

        return [
            'billing_month' => $month->format('Y-m'),
            'month_label' => $month->format('F Y'),
            'status' => $state->value,
            'status_label' => $state->label(),
            'amount' => MembershipFees::money($amountCents),
            'amount_cents' => $amountCents,
            'currency' => strtoupper($currency),
            'paid_at' => $payment?->paid_at?->toDateString(),
            'source' => $source?->value,
            'source_label' => $source?->label(),
            'recorded_by' => $payment?->recordedBy?->name,
            'note' => $payment?->note,
            'reminder_sent_at' => $remindedAt?->toDateTimeString(),
            'has_record' => $payment !== null,
            'editable' => $payment === null || $source === PaymentSource::Manual,
        ];
    }
}
