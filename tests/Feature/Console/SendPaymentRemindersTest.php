<?php

use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\User;
use App\Notifications\PaymentReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('failed payments trigger a reminder once and only once', function () {
    Notification::fake();

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $payment = ChildPayment::factory()->for($child)->for($parent)->create([
        'status' => 'failed',
        'paid_at' => null,
        'reminded_at' => null,
    ]);

    $this->artisan('payments:send-reminders')->assertSuccessful();

    Notification::assertSentTo($parent, PaymentReminderNotification::class);
    expect($payment->fresh()->reminded_at)->not->toBeNull();

    // A second run must not notify the parent again.
    $this->artisan('payments:send-reminders')->assertSuccessful();
    Notification::assertSentToTimes($parent, PaymentReminderNotification::class, 1);
});

test('settled payments are not reminded', function () {
    Notification::fake();

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    ChildPayment::factory()->for($child)->for($parent)->create([
        'status' => 'succeeded',
        'paid_at' => now(),
        'reminded_at' => null,
    ]);

    $this->artisan('payments:send-reminders')->assertSuccessful();

    Notification::assertNothingSent();
});
