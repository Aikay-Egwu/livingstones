<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\ChildPayment;
use App\Models\PaymentMethod;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\StripeObject;
use Stripe\Webhook;

/**
 * Receives Stripe webhook events and mirrors subscription and payment state
 * locally. Every handler is idempotent so Stripe retries are safe.
 */
class StripeWebhookController extends Controller
{
    /**
     * Verify the signature and dispatch the event to its handler.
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
            'payment_intent.succeeded' => $this->syncPaymentIntent($object),
            'invoice.paid' => $this->syncInvoice($object, true),
            'invoice.payment_failed' => $this->syncInvoice($object, false),
            'payment_method.attached' => $this->storePaymentMethod($object),
            default => null,
        };

        return response('ok');
    }

    /**
     * Create or update the local mirror of a Stripe subscription. Child payment
     * subscriptions are linked to their local payment instead of a membership.
     */
    private function syncSubscription(StripeObject $subscription): void
    {
        $data = $subscription->toArray();
        $metadata = $data['metadata'] ?? [];

        if (is_array($metadata) && isset($metadata['child_payment_id'])) {
            $this->linkChildSubscription($data, $metadata);

            return;
        }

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

    /**
     * Link a Stripe subscription to its local child payment.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $metadata
     */
    private function linkChildSubscription(array $data, array $metadata): void
    {
        $paymentId = $metadata['child_payment_id'] ?? null;
        $subscriptionId = $data['id'] ?? null;

        if (! is_string($paymentId) || ! is_string($subscriptionId)) {
            return;
        }

        $payment = ChildPayment::find($paymentId);

        if ($payment === null) {
            return;
        }

        // Preserve an already-settled status; only cancel overrides it.
        $status = match ((string) ($data['status'] ?? '')) {
            'canceled', 'unpaid', 'incomplete_expired' => PaymentStatus::Canceled,
            default => $payment->status,
        };

        $payment->forceFill([
            'stripe_subscription_id' => $subscriptionId,
            'status' => $status,
        ])->save();

        Log::info('Child subscription synced', ['payment_id' => $payment->id]);
    }

    /**
     * Settle the local one-time payment a PaymentIntent belongs to.
     */
    private function syncPaymentIntent(StripeObject $intent): void
    {
        $data = $intent->toArray();
        $paymentId = $data['metadata']['child_payment_id'] ?? null;

        if (! is_string($paymentId) || $paymentId === '') {
            return;
        }

        ChildPayment::whereKey($paymentId)->update([
            'status' => PaymentStatus::Succeeded->value,
            'stripe_payment_intent_id' => (string) $data['id'],
            'paid_at' => now(),
            'receipt_url' => $this->receiptUrl($data),
        ]);

        Log::info('Child payment settled', ['payment_id' => $paymentId]);
    }

    /**
     * Settle or fail the local recurring payment an invoice belongs to.
     */
    private function syncInvoice(StripeObject $invoice, bool $paid): void
    {
        $data = $invoice->toArray();
        $subscriptionId = $this->subscriptionIdFromInvoice($data);

        if ($subscriptionId === null) {
            return;
        }

        $payment = ChildPayment::query()
            ->where('stripe_subscription_id', $subscriptionId)
            ->latest()
            ->first();

        if ($payment === null) {
            return;
        }

        $payment->forceFill([
            'status' => $paid ? PaymentStatus::Succeeded : PaymentStatus::Failed,
            'paid_at' => $paid ? ($payment->paid_at ?? now()) : null,
            'receipt_url' => $paid
                ? (string) ($data['hosted_invoice_url'] ?? $data['invoice_pdf'] ?? $payment->receipt_url)
                : $payment->receipt_url,
        ])->save();

        Log::info('Child invoice synced', [
            'payment_id' => $payment->id,
            'paid' => $paid,
        ]);
    }

    /**
     * Save a card Stripe just attached to a customer.
     */
    private function storePaymentMethod(StripeObject $method): void
    {
        $data = $method->toArray();
        $customerId = $data['customer'] ?? null;
        $methodId = $data['id'] ?? null;

        if (! is_string($customerId) || ! is_string($methodId)) {
            return;
        }

        $user = User::query()->where('stripe_customer_id', $customerId)->first();

        if ($user === null) {
            return;
        }

        $card = is_array($data['card'] ?? null) ? $data['card'] : [];
        $existing = PaymentMethod::query()->where('stripe_payment_method_id', $methodId)->first();
        $isDefault = $existing?->is_default;

        PaymentMethod::updateOrCreate(
            ['stripe_payment_method_id' => $methodId],
            [
                'user_id' => $user->id,
                'brand' => is_string($card['brand'] ?? null) ? $card['brand'] : null,
                'last4' => is_string($card['last4'] ?? null) ? $card['last4'] : null,
                'exp_month' => is_numeric($card['exp_month'] ?? null) ? (int) $card['exp_month'] : null,
                'exp_year' => is_numeric($card['exp_year'] ?? null) ? (int) $card['exp_year'] : null,
                // First card becomes the default; later events keep the existing choice.
                'is_default' => $isDefault ?? ! $user->paymentMethods()->exists(),
            ],
        );
    }

    /**
     * Pull the receipt URL out of a PaymentIntent payload, if present.
     *
     * @param  array<string, mixed>  $data
     */
    private function receiptUrl(array $data): ?string
    {
        $receipt = $data['charges']['data'][0]['receipt_url'] ?? null;

        return is_string($receipt) ? $receipt : null;
    }

    /**
     * Resolve the subscription id from an invoice, across API versions.
     *
     * @param  array<string, mixed>  $data
     */
    private function subscriptionIdFromInvoice(array $data): ?string
    {
        $id = $data['subscription'] ?? ($data['parent']['subscription_details']['subscription'] ?? null);

        return is_string($id) && $id !== '' ? $id : null;
    }
}
