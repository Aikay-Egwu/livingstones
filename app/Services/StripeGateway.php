<?php

namespace App\Services;

use App\Enums\PaymentType;
use App\Models\User;
use Stripe\StripeClient;

/**
 * Thin wrapper around the Stripe SDK for memberships and per-child payments.
 *
 * Payments stay disabled until the Stripe environment variables are set,
 * which keeps the rest of the platform fully usable without keys.
 */
class StripeGateway
{
    /**
     * Whether this deployment has the credentials needed to take payments.
     */
    public function isConfigured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    /**
     * The Stripe Price ID configured for a commitment frequency, if any.
     */
    public function priceId(string $commitment): ?string
    {
        $price = config("services.stripe.prices.{$commitment}");

        return is_string($price) && $price !== '' ? $price : null;
    }

    /**
     * Create a hosted Checkout Session for a recurring membership and return its URL.
     */
    public function createSubscriptionCheckout(
        User $user,
        string $commitment,
        string $priceId,
        string $successUrl,
        string $cancelUrl,
    ): string {
        $session = $this->client()->checkout->sessions->create([
            'mode' => 'subscription',
            'customer_email' => $user->email,
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'client_reference_id' => (string) $user->id,
            // Copied onto the subscription so webhooks can resolve the member.
            'subscription_data' => [
                'metadata' => [
                    'user_id' => (string) $user->id,
                    'commitment' => $commitment,
                ],
            ],
        ]);

        return (string) $session->url;
    }

    /**
     * Return the member's Stripe customer id, creating the customer once and
     * reusing it for every future payment.
     */
    public function ensureCustomer(User $user): string
    {
        // Reuse the stored customer so members are never duplicated in Stripe.
        if (is_string($user->stripe_customer_id) && $user->stripe_customer_id !== '') {
            return $user->stripe_customer_id;
        }

        $customer = $this->client()->customers->create([
            'email' => $user->email,
            'name' => $user->name,
            'metadata' => ['user_id' => (string) $user->id],
        ]);

        $user->forceFill(['stripe_customer_id' => $customer->id])->save();

        return (string) $customer->id;
    }

    /**
     * Create a hosted Checkout Session for a per-child payment and return its URL.
     *
     * One-time gifts use a PaymentIntent; recurring commitments create a monthly
     * Subscription. Both carry the supplied metadata so webhooks can link back.
     *
     * @param  array<string, string>  $metadata
     */
    public function createChildCheckout(
        User $user,
        string $description,
        PaymentType $type,
        int $amountCents,
        array $metadata,
        string $successUrl,
        string $cancelUrl,
    ): string {
        $currency = (string) config('services.stripe.currency', 'gbp');

        $priceData = [
            'currency' => $currency,
            'unit_amount' => $amountCents,
            'product_data' => ['name' => $description],
        ];

        $params = [
            'customer' => $this->ensureCustomer($user),
            'line_items' => [['price_data' => $priceData, 'quantity' => 1]],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'metadata' => $metadata,
        ];

        if ($type === PaymentType::Recurring) {
            $priceData['recurring'] = ['interval' => 'month'];
            $params['mode'] = 'subscription';
            $params['line_items'][0]['price_data'] = $priceData;
            $params['subscription_data'] = ['metadata' => $metadata];
        } else {
            $params['mode'] = 'payment';
            // Ask Stripe to keep the card on file for future charges.
            $params['payment_intent_data'] = [
                'setup_future_usage' => 'off_session',
                'metadata' => $metadata,
            ];
        }

        $session = $this->client()->checkout->sessions->create($params);

        return (string) $session->url;
    }

    /**
     * Create a hosted Checkout Session that saves a card without charging it.
     */
    public function createSetupCheckout(User $user, string $successUrl, string $cancelUrl): string
    {
        $metadata = ['user_id' => (string) $user->id];

        $session = $this->client()->checkout->sessions->create([
            'mode' => 'setup',
            'customer' => $this->ensureCustomer($user),
            'metadata' => $metadata,
            'setup_intent_data' => ['metadata' => $metadata],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ]);

        return (string) $session->url;
    }

    /**
     * Remove a saved card from Stripe.
     */
    public function detachPaymentMethod(string $paymentMethodId): void
    {
        $this->client()->paymentMethods->detach($paymentMethodId);
    }

    /**
     * Build a Stripe client on demand so a missing key never breaks a page.
     */
    protected function client(): StripeClient
    {
        return new StripeClient((string) config('services.stripe.secret'));
    }
}
