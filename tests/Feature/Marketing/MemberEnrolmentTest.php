<?php

use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\MemberApplication;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ChildAddedNotification;
use App\Notifications\MemberWelcomeNotification;
use App\Support\MembershipFees;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('step 1 registers the parent, starts an application, and signs them in', function () {
    Notification::fake();

    $this->post(route('apply.store'), [
        'name' => 'Grace Okafor',
        'email' => 'grace@example.com',
        'gender' => 'female',
        'phone' => '447700900000',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('apply.children'));

    $parent = User::where('email', 'grace@example.com')->first();

    expect($parent)->not->toBeNull()
        ->and($parent->gender)->toBe('female');

    $this->assertAuthenticatedAs($parent);

    // The application record ties the review workflow to this parent account.
    expect(MemberApplication::where('user_id', $parent->id)->exists())->toBeTrue();

    // A verification link is emailed as soon as the account exists.
    Notification::assertSentTo($parent, VerifyEmail::class);

    // The new member also receives a welcome email.
    Notification::assertSentTo($parent, MemberWelcomeNotification::class);
});

test('step 1 requires a password and valid gender', function () {
    $this->post(route('apply.store'), [
        'name' => 'No Password',
        'email' => 'nopass@example.com',
        'gender' => 'unknown',
        'phone' => '447700900000',
    ])->assertSessionHasErrors(['password', 'gender']);
});

test('step 2 adds a child and finishes at the confirmation page', function () {
    Notification::fake();

    $parent = User::factory()->unverified()->create();
    $class = ClassRoom::factory()->create(['name' => 'Seniors', 'min_age' => 9, 'max_age' => 12, 'fees' => '7.99']);

    $this->actingAs($parent)
        ->post(route('apply.children.store'), [
            'first_name' => 'Amara',
            'last_name' => 'Okafor',
            'date_of_birth' => now()->subYears(10)->toDateString(),
            'action' => 'save',
        ])
        ->assertRedirect(route('apply.complete'));

    $child = $parent->children()->where('first_name', 'Amara')->first();

    expect($child)->not->toBeNull()
        ->and($child->age_group)->toBe('9-12')
        ->and($child->class_id)->toBe($class->id);

    Notification::assertSentTo($parent, ChildAddedNotification::class, fn ($notification) => $notification->toArray($parent)['monthly_fee'] === '7.99');
});

test('step 2 can add another child and stay on the page', function () {
    Notification::fake();

    $parent = User::factory()->unverified()->create();

    $this->actingAs($parent)
        ->post(route('apply.children.store'), [
            'first_name' => 'Ethan',
            'last_name' => 'Okafor',
            'date_of_birth' => now()->subYears(7)->toDateString(),
            'action' => 'save_and_add',
        ])
        ->assertRedirect();

    expect($parent->children()->count())->toBe(1);

    Notification::assertSentTo($parent, ChildAddedNotification::class);
});

test('step 2 applies the shared minimum entry age and exposes it to the picker', function () {
    $this->travelTo(now()->setDate(2026, 6, 15));
    $parent = User::factory()->unverified()->create();
    $data = ['first_name' => 'Ethan', 'last_name' => 'Okafor', 'action' => 'save_and_add'];

    $this->actingAs($parent)->get(route('apply.children'))
        ->assertInertia(fn ($page) => $page
            ->where('childDateBounds.min', '2009-06-16')
            ->where('childDateBounds.max', '2022-12-31')
        );

    $this->actingAs($parent)->post(route('apply.children.store'), [...$data, 'date_of_birth' => '2023-01-01'])
        ->assertSessionHasErrors('date_of_birth');

    $this->actingAs($parent)->post(route('apply.children.store'), [...$data, 'date_of_birth' => '2022-12-31'])
        ->assertSessionHasNoErrors();

    expect($parent->children()->sole()->age_group)->toBe('3-4');

    $this->travelBack();
});

test('the confirmation page shows the fee total based on the child count', function () {
    Setting::put(Setting::MEMBERSHIP_CHILD_FEE, '5000');

    $parent = User::factory()->create();
    Child::factory()->for($parent)->count(2)->create();

    $this->actingAs($parent)
        ->get(route('apply.complete'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('marketing/apply-complete')
            ->where('summary.children', 2)
            ->where('summary.total', '100.00')
            ->where('summary.outstanding', '100.00')
        );
});

test('membership fees multiply the per-child fee by the number of children', function () {
    Setting::put(Setting::MEMBERSHIP_CHILD_FEE, '2500');

    $parent = User::factory()->create();
    Child::factory()->for($parent)->count(3)->create();

    $summary = MembershipFees::summary($parent);

    expect($summary['children'])->toBe(3)
        ->and($summary['per_child'])->toBe('25.00')
        ->and($summary['total'])->toBe('75.00');
});

test('membership totals sum each assigned class fee rather than the fallback', function () {
    Setting::put(Setting::MEMBERSHIP_CHILD_FEE, '5000');
    $parent = User::factory()->create();
    $juniors = ClassRoom::factory()->create(['name' => 'Juniors', 'min_age' => 5, 'max_age' => 8, 'fees' => '6.99']);
    $seniors = ClassRoom::factory()->create(['name' => 'Seniors', 'min_age' => 9, 'max_age' => 12, 'fees' => '7.99']);
    $teens = ClassRoom::factory()->create(['name' => 'Teens', 'min_age' => 13, 'max_age' => 16, 'fees' => '8.99']);

    Child::factory()->for($parent)->create(['first_name' => 'Ada', 'class_id' => $juniors->id]);
    Child::factory()->for($parent)->create(['first_name' => 'Ethan', 'class_id' => $seniors->id]);
    Child::factory()->for($parent)->create(['first_name' => 'Zara', 'class_id' => $teens->id]);

    $summary = MembershipFees::summary($parent);

    expect($summary['total'])->toBe('23.97')
        ->and($summary['outstanding'])->toBe('23.97')
        ->and($summary['fees'])->toHaveCount(3)
        ->and($summary['fees'][1]['amount'])->toBe('7.99');
});
