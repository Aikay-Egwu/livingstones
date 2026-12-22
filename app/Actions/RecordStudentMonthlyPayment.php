<?php

namespace App\Actions;

use App\Enums\PaymentSource;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\User;
use App\Support\StudentPayments;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records or clears a manual monthly payment for one student.
 */
class RecordStudentMonthlyPayment
{
    /**
     * Apply an administrator's status update for a single billing month.
     *
     * @param  array{
     *     billing_month: string,
     *     status: string,
     *     amount?: string|int|float|null,
     *     paid_at?: string|null,
     *     note?: string|null
     * }  $data
     */
    public function handle(Child $child, array $data, User $actor): ?ChildPayment
    {
        $month = StudentPayments::parseMonth($data['billing_month'])->format('Y-m');

        return DB::transaction(function () use ($child, $data, $actor, $month): ?ChildPayment {
            $existing = ChildPayment::query()
                ->where('child_id', $child->id)
                ->where('billing_month', $month)
                ->lockForUpdate()
                ->first();

            if ($existing !== null && $existing->source !== PaymentSource::Manual) {
                throw ValidationException::withMessages([
                    'status' => __('This month is linked to a Stripe payment and cannot be edited manually.'),
                ]);
            }

            if ($data['status'] === 'unpaid') {
                $existing?->delete();

                return null;
            }

            $status = match ($data['status']) {
                'paid' => PaymentStatus::Succeeded,
                'pending' => PaymentStatus::Pending,
                'failed' => PaymentStatus::Failed,
                default => throw ValidationException::withMessages([
                    'status' => __('Choose a valid payment status.'),
                ]),
            };

            $attributes = [
                'user_id' => $child->user_id,
                'amount' => (int) round(((float) ($data['amount'] ?? 0)) * 100),
                'currency' => strtolower((string) config('services.stripe.currency', 'gbp')),
                'type' => PaymentType::Recurring,
                'status' => $status,
                'source' => PaymentSource::Manual,
                'recorded_by_id' => $actor->id,
                'paid_at' => $status === PaymentStatus::Succeeded && isset($data['paid_at'])
                    ? CarbonImmutable::parse($data['paid_at'])->startOfDay()
                    : null,
                'note' => filled($data['note'] ?? null) ? trim((string) $data['note']) : null,
                // Changing into failed deserves a fresh failure-reminder cycle.
                'reminded_at' => $existing?->status === $status ? $existing->reminded_at : null,
            ];

            if ($existing !== null) {
                $existing->update($attributes);

                return $existing->refresh();
            }

            return ChildPayment::create([
                ...$attributes,
                'child_id' => $child->id,
                'billing_month' => $month,
            ]);
        });
    }
}
