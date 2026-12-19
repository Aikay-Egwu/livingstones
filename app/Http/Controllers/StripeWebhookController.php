<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\StripeObject;
use Stripe\Webhook;

/**
 * Receives Stripe webhook events and mirrors subscription state locally.
 */
class StripeWebhookController extends Controller
{
    /**
     * Verify the signature and apply the subscription event.
     */
    public function __invoke(Request $request): Response
    {
        $secret = (string) config('services.stripe.webhook_secret');

        // Never trust a payload we cannot cryptographically verify.
        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
            );
        } catch (\Throwable $e) {
            Log::warning('Stripe webhook rejected', ['reason' => $e->getMessage()]);

            return response('Invalid signature', 400);
        }

        $object = $event->data->object;

        match ($event->type) {
            'customer.subscription.created',
            'customer.subscription.updated',
            'customer.subscription.deleted' => $this->syncSubscription($object),
            default => null,
        };

        return response('ok');
    }

    /**
     * Create or update the local mirror of a Stripe subscription.
     */
    private function syncSubscription(StripeObject $subscription): void
    {
        $data = $subscription->toArray();
        $userId = $data['metadata']['user_id'] ?? null;

        if (! is_string($userId) || $userId === '') {
            return;
        }

        $item = $data['items']['data'][0] ?? [];
        $cancelAt = $data['cancel_at'] ?? null;
        $price = is_array($item) ? ($item['price']['id'] ?? null) : null;

        Subscription::updateOrCreate(
            ['stripe_id' => $data['id']],
            [
                'user_id' => (int) $userId,
                'type' => (string) ($data['metadata']['commitment'] ?? 'monthly'),
                'stripe_status' => (string) ($data['status'] ?? 'active'),
                'stripe_price' => is_string($price) ? $price : null,
                'quantity' => is_array($item) ? (int) ($item['quantity'] ?? 1) : 1,
                'ends_at' => is_numeric($cancelAt) ? now()->setTimestamp((int) $cancelAt) : null,
            ],
        );

        Log::info('Membership subscription synced', [
            'user_id' => $userId,
            'status' => $data['status'] ?? 'unknown',
        ]);
    }
}
