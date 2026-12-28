<?php

use App\Enums\PaymentSource;
use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\ClassRoom;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected from the payments page', function () {
    $this->get(route('portal.payments.index'))->assertRedirect(route('login'));
});

test('a parent sees only their own children and saved cards', function () {
    $parent = User::factory()->create();
    $other = User::factory()->create();

    $mine = Child::factory()->for($parent)->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
    Child::factory()->for($other)->create(['first_name' => 'Zoe']);
    ChildPayment::factory()->for($mine)->for($parent)->create();
    PaymentMethod::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->get(route('portal.payments.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/payments')
            ->has('children', 1)
            ->where('children.0.name', 'Ada Lovelace')
            ->has('children.0.payments', 1)
            ->has('paymentMethods', 1)
        );
});

test('parent payment history names the month a manual payment covers', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    ChildPayment::factory()->for($child)->for($parent)->recurring()->create([
        'billing_month' => '2026-11',
        'source' => PaymentSource::Manual,
        'paid_at' => '2026-11-04',
    ]);

    $this->actingAs($parent)
        ->get(route('portal.payments.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/payments')
            ->where('children.0.payments.0.billing_month_label', 'November 2026')
        );
});

test('checkout is blocked and records nothing when stripe is not configured', function () {
    config(['services.stripe.secret' => null]);
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->post(route('portal.payments.checkout'), [
            'child_id' => $child->id,
            'type' => 'one_time',
            'amount' => 20,
        ])
        ->assertRedirect();

    expect(ChildPayment::count())->toBe(0);
});

test('a payment payload for an invalid child is rejected', function () {
    $parent = User::factory()->create();

    $this->actingAs($parent)
        ->post(route('portal.payments.checkout'), [
            'child_id' => 99999,
            'type' => 'one_time',
            'amount' => 20,
        ])
        ->assertSessionHasErrors('child_id');
});

test('an invalid payment type is rejected', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->post(route('portal.payments.checkout'), [
            'child_id' => $child->id,
            'type' => 'weekly',
            'amount' => 20,
        ])
        ->assertSessionHasErrors('type');
});

test('a parent cannot pay for another parent child', function () {
    $parent = User::factory()->create();
    $stranger = Child::factory()->create();

    $this->actingAs($parent)
        ->post(route('portal.payments.checkout'), [
            'child_id' => $stranger->id,
            'type' => 'one_time',
            'amount' => 20,
        ])
        ->assertForbidden();
});

test('a parent can set one of their cards as default', function () {
    $parent = User::factory()->create();
    $first = PaymentMethod::factory()->for($parent)->create(['is_default' => true]);
    $second = PaymentMethod::factory()->for($parent)->create(['is_default' => false]);

    $this->actingAs($parent)
        ->patch(route('portal.payments.cards.default', $second))
        ->assertRedirect();

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();
});

test('a parent cannot change another parent card', function () {
    $parent = User::factory()->create();
    $card = PaymentMethod::factory()->create();

    $this->actingAs($parent)
        ->patch(route('portal.payments.cards.default', $card))
        ->assertForbidden();
});

test('a parent can remove their own card', function () {
    $parent = User::factory()->create();
    $card = PaymentMethod::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->delete(route('portal.payments.cards.destroy', $card))
        ->assertRedirect();

    expect(PaymentMethod::whereKey($card->id)->exists())->toBeFalse();
});

test('monthly checkout rejects amounts different from the assigned class fee', function () {
    $parent = User::factory()->create();
    $class = ClassRoom::factory()->create(['fees' => '6.99']);
    $child = Child::factory()->for($parent)->create(['class_id' => $class->id]);

    $this->actingAs($parent)->post(route('portal.payments.checkout'), [
        'child_id' => $child->id,
        'type' => 'recurring',
        'amount' => '7.99',
    ])->assertSessionHasErrors('amount');

    expect(ChildPayment::query()->count())->toBe(0);
});

test('monthly checkout accepts the class fee and passes it to Stripe', function () {
    $parent = User::factory()->create();
    $class = ClassRoom::factory()->create(['fees' => '6.99']);
    $child = Child::factory()->for($parent)->create(['class_id' => $class->id]);
    $stripe = Mockery::mock(StripeGateway::class);
    $stripe->shouldReceive('isConfigured')->once()->andReturn(true);
    $stripe->shouldReceive('createChildCheckout')->once()
        ->withArgs(fn ($user, $description, $type, $amount) => $user->is($parent) && $type->value === 'recurring' && $amount === 699)
        ->andReturn('https://checkout.stripe.test/session');
    $this->app->instance(StripeGateway::class, $stripe);

    $this->actingAs($parent)->post(route('portal.payments.checkout'), [
        'child_id' => $child->id,
        'type' => 'recurring',
        'amount' => '6.99',
    ])->assertRedirect();

    expect(ChildPayment::query()->firstOrFail()->amount)->toBe(699);
});
