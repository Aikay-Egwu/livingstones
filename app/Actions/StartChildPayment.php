<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\User;
use App\Services\StripeGateway;

/**
 * Begins a per-child payment by recording it locally and returning a Stripe
 * Checkout URL. The webhook later settles the record.
 */
class StartChildPayment
{
    public function __construct(private readonly StripeGateway $stripe) {}

    /**
     * Create the pending payment and a Checkout URL, or null when payments are off.
     */
    public function handle(User $parent, Child $child, PaymentType $type, int $amountCents): ?string
    {
        if (! $this->stripe->isConfigured()) {
            return null;
        }

        $currency = (string) config('services.stripe.currency', 'gbp');

        // Persist the intent first so the webhook can find it by id.
        $payment = ChildPayment::create([
            'child_id' => $child->id,
            'user_id' => $parent->id,
            'amount' => $amountCents,
            'currency' => $currency,
            'type' => $type,
            'status' => PaymentStatus::Pending,
        ]);

        return $this->stripe->createChildCheckout(
            $parent,
            __('Contribution for :child', ['child' => $child->fullName()]),
            $type,
            $amountCents,
            [
                'child_payment_id' => (string) $payment->id,
                'child_id' => (string) $child->id,
            ],
            route('portal.payments.success'),
            route('portal.payments.index'),
        );
    }
}
