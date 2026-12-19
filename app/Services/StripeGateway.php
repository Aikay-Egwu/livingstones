<?php

namespace App\Services;

use App\Models\User;
use Stripe\StripeClient;

/**
 * Thin wrapper around the Stripe SDK for membership subscriptions.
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
        // The client is built on demand so a missing key never breaks a page.
        $stripe = new StripeClient((string) config('services.stripe.secret'));

        $session = $stripe->checkout->sessions->create([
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
}
