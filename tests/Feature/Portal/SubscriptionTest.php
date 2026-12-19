<?php

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected from the membership page', function () {
    $this->get(route('portal.membership.index'))->assertRedirect(route('login'));
});

test('a parent can view the membership page', function () {
    $parent = User::factory()->create();

    $this->actingAs($parent)
        ->get(route('portal.membership.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/membership')
            ->has('commitments', 3)
            ->where('subscription', null)
        );
});

test('checkout is blocked when stripe is not configured', function () {
    config(['services.stripe.secret' => null]);
    $parent = User::factory()->create();

    $this->actingAs($parent)
        ->post(route('portal.membership.checkout'), ['commitment' => 'monthly'])
        ->assertRedirect();

    // No Stripe redirect and no local subscription should be created.
    expect(Subscription::count())->toBe(0);
});

test('an invalid commitment is rejected', function () {
    $parent = User::factory()->create();

    $this->actingAs($parent)
        ->post(route('portal.membership.checkout'), ['commitment' => 'weekly'])
        ->assertSessionHasErrors('commitment');
});

test('a signed webhook mirrors the subscription locally', function () {
    $secret = 'whsec_testsecret';
    config(['services.stripe.webhook_secret' => $secret]);

    $parent = User::factory()->create();

    // Build a valid Stripe signature header for the raw payload.
    $payload = json_encode([
        'id' => 'evt_test',
        'type' => 'customer.subscription.created',
        'data' => ['object' => [
            'id' => 'sub_test_123',
            'status' => 'active',
            'cancel_at' => null,
            'metadata' => ['user_id' => (string) $parent->id, 'commitment' => 'quarterly'],
            'items' => ['data' => [['price' => ['id' => 'price_abc'], 'quantity' => 1]]],
        ]],
    ]);

    $timestamp = time();
    $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

    $this->call('POST', route('stripe.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ], $payload)->assertOk();

    $subscription = Subscription::where('stripe_id', 'sub_test_123')->first();

    expect($subscription)->not->toBeNull()
        ->and($subscription->user_id)->toBe($parent->id)
        ->and($subscription->type)->toBe('quarterly')
        ->and($subscription->stripe_status)->toBe('active')
        ->and($subscription->isActive())->toBeTrue();
});

test('a webhook with an invalid signature is rejected', function () {
    config(['services.stripe.webhook_secret' => 'whsec_testsecret']);

    $this->call('POST', route('stripe.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => 't=123,v1=deadbeef',
    ], '{"type":"customer.subscription.deleted"}')->assertStatus(400);
});
