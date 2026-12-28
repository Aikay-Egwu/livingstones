<?php

use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\ClassRoom;
use App\Models\PaymentReminder;
use App\Models\User;
use App\Notifications\ExpiredPaymentReminderNotification;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

test('a parent gets one reminder when last month has expired without a payment', function () {
    CarbonImmutable::setTestNow('2026-12-20 09:00:00');
    Notification::fake();

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create([
        'first_name' => 'Amara',
        'last_name' => 'Okafor',
    ]);
    $child->forceFill(['created_at' => CarbonImmutable::parse('2026-09-05')])->saveQuietly();

    $this->artisan('payments:send-expired-reminders')->assertSuccessful();

    Notification::assertSentToTimes($parent, ExpiredPaymentReminderNotification::class, 1);
    Notification::assertSentTo(
        $parent,
        ExpiredPaymentReminderNotification::class,
        function (ExpiredPaymentReminderNotification $notification) use ($parent): bool {
            $payload = $notification->toArray($parent);

            return $payload['child'] === 'Amara Okafor'
                && $payload['months'] === ['November 2026'];
        },
    );

    expect(PaymentReminder::query()
        ->where('child_id', $child->id)
        ->orderBy('billing_month')
        ->pluck('billing_month')
        ->all())->toBe(['2026-11']);

    // A second sweep must not remind the parent about the same months again.
    $this->artisan('payments:send-expired-reminders')->assertSuccessful();

    Notification::assertSentToTimes($parent, ExpiredPaymentReminderNotification::class, 1);
    expect(PaymentReminder::query()->where('child_id', $child->id)->count())->toBe(1);
});

test('months with any recorded payment are not treated as expired', function () {
    CarbonImmutable::setTestNow('2026-12-20 09:00:00');
    Notification::fake();

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $child->forceFill(['created_at' => CarbonImmutable::parse('2026-09-05')])->saveQuietly();

    ChildPayment::factory()->for($child)->create([
        'billing_month' => '2026-09',
        'status' => 'succeeded',
        'paid_at' => '2026-09-10',
    ]);
    ChildPayment::factory()->for($child)->create([
        'billing_month' => '2026-10',
        'status' => 'failed',
        'paid_at' => null,
    ]);

    $this->artisan('payments:send-expired-reminders')->assertSuccessful();

    Notification::assertSentTo(
        $parent,
        ExpiredPaymentReminderNotification::class,
        fn (ExpiredPaymentReminderNotification $notification): bool => $notification
            ->toArray($parent)['months'] === ['November 2026'],
    );
    expect(PaymentReminder::query()
        ->where('child_id', $child->id)
        ->pluck('billing_month')
        ->all())->toBe(['2026-11']);
});

test('the current month and months before enrolment are not reminded', function () {
    CarbonImmutable::setTestNow('2026-12-20 09:00:00');
    Notification::fake();

    $parent = User::factory()->create();
    Child::factory()->for($parent)->create();

    $this->artisan('payments:send-expired-reminders')->assertSuccessful();

    Notification::assertNothingSent();
    expect(PaymentReminder::query()->count())->toBe(0);
});

test('an expired reminder names the assigned class fee', function () {
    CarbonImmutable::setTestNow('2026-12-20 09:00:00');
    Notification::fake();

    $parent = User::factory()->create();
    $class = ClassRoom::factory()->create(['fees' => '8.99']);
    $child = Child::factory()->for($parent)->create(['class_id' => $class->id]);
    $child->forceFill(['created_at' => CarbonImmutable::parse('2026-09-05')])->saveQuietly();

    $this->artisan('payments:send-expired-reminders')->assertSuccessful();

    Notification::assertSentTo($parent, ExpiredPaymentReminderNotification::class, fn ($notification) => str_contains($notification->toArray($parent)['message'], 'GBP 8.99'));
});
