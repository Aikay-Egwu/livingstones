<?php

use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Build a valid Stripe signature header and post the payload to the webhook.
 *
 * @param  array<string, mixed>  $event
 */
function postStripeWebhook(array $event, string $secret = 'whsec_testsecret'): void
{
    config(['services.stripe.webhook_secret' => $secret]);

    $payload = json_encode($event);
    $timestamp = time();
    $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

    test()->call('POST', route('stripe.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ], $payload)->assertOk();
}

test('payment_intent.succeeded settles the matching child payment', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $payment = ChildPayment::factory()->for($child)->for($parent)->create([
        'status' => 'pending',
        'paid_at' => null,
    ]);

    postStripeWebhook([
        'id' => 'evt_pi',
        'type' => 'payment_intent.succeeded',
        'data' => ['object' => [
            'id' => 'pi_123',
            'metadata' => ['child_payment_id' => (string) $payment->id],
            'charges' => ['data' => [['receipt_url' => 'https://stripe.test/receipt']]],
        ]],
    ]);

    $fresh = $payment->fresh();

    expect($fresh->status->value)->toBe('succeeded')
        ->and($fresh->stripe_payment_intent_id)->toBe('pi_123')
        ->and($fresh->paid_at)->not->toBeNull()
        ->and($fresh->receipt_url)->toBe('https://stripe.test/receipt');
});

test('invoice.paid settles the child payment tied to the subscription', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $payment = ChildPayment::factory()->for($child)->for($parent)->recurring()->create([
        'status' => 'pending',
        'stripe_subscription_id' => 'sub_recurring',
        'paid_at' => null,
    ]);

    postStripeWebhook([
        'id' => 'evt_invoice',
        'type' => 'invoice.paid',
        'data' => ['object' => [
            'id' => 'in_123',
            'subscription' => 'sub_recurring',
            'hosted_invoice_url' => 'https://stripe.test/invoice',
        ]],
    ]);

    $fresh = $payment->fresh();

    expect($fresh->status->value)->toBe('succeeded')
        ->and($fresh->paid_at)->not->toBeNull()
        ->and($fresh->receipt_url)->toBe('https://stripe.test/invoice');
});

test('invoice.payment_failed marks the child payment as failed', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $payment = ChildPayment::factory()->for($child)->for($parent)->recurring()->create([
        'status' => 'pending',
        'stripe_subscription_id' => 'sub_recurring',
    ]);

    postStripeWebhook([
        'id' => 'evt_invoice_failed',
        'type' => 'invoice.payment_failed',
        'data' => ['object' => [
            'id' => 'in_124',
            'subscription' => 'sub_recurring',
        ]],
    ]);

    expect($payment->fresh()->status->value)->toBe('failed');
});

test('a child subscription webhook links the subscription id', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $payment = ChildPayment::factory()->for($child)->for($parent)->recurring()->create([
        'status' => 'pending',
        'stripe_subscription_id' => null,
    ]);

    postStripeWebhook([
        'id' => 'evt_sub',
        'type' => 'customer.subscription.created',
        'data' => ['object' => [
            'id' => 'sub_child',
            'status' => 'active',
            'metadata' => ['child_payment_id' => (string) $payment->id],
        ]],
    ]);

    expect($payment->fresh()->stripe_subscription_id)->toBe('sub_child');
});

test('cancelling a child subscription marks the payment canceled', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $payment = ChildPayment::factory()->for($child)->for($parent)->recurring()->create([
        'status' => 'succeeded',
        'stripe_subscription_id' => 'sub_child',
    ]);

    postStripeWebhook([
        'id' => 'evt_sub_deleted',
        'type' => 'customer.subscription.deleted',
        'data' => ['object' => [
            'id' => 'sub_child',
            'status' => 'canceled',
            'metadata' => ['child_payment_id' => (string) $payment->id],
        ]],
    ]);

    expect($payment->fresh()->status->value)->toBe('canceled');
});

test('payment_method.attached saves the card and the first becomes default', function () {
    $parent = User::factory()->create(['stripe_customer_id' => 'cus_123']);

    postStripeWebhook([
        'id' => 'evt_pm',
        'type' => 'payment_method.attached',
        'data' => ['object' => [
            'id' => 'pm_123',
            'customer' => 'cus_123',
            'card' => ['brand' => 'visa', 'last4' => '4242', 'exp_month' => 4, 'exp_year' => 2030],
        ]],
    ]);

    $method = PaymentMethod::where('stripe_payment_method_id', 'pm_123')->first();

    expect($method)->not->toBeNull()
        ->and($method->user_id)->toBe($parent->id)
        ->and($method->last4)->toBe('4242')
        ->and($method->is_default)->toBeTrue();
});

test('payment_method.attached is idempotent on retries', function () {
    $parent = User::factory()->create(['stripe_customer_id' => 'cus_123']);

    $event = [
        'id' => 'evt_pm',
        'type' => 'payment_method.attached',
        'data' => ['object' => [
            'id' => 'pm_123',
            'customer' => 'cus_123',
            'card' => ['brand' => 'visa', 'last4' => '4242', 'exp_month' => 4, 'exp_year' => 2030],
        ]],
    ];

    postStripeWebhook($event);
    postStripeWebhook($event);

    expect(PaymentMethod::where('stripe_payment_method_id', 'pm_123')->count())->toBe(1);
});
