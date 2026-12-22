<?php

use App\Models\Child;
use App\Models\User;
use App\Notifications\ChildAddedNotification;
use App\Notifications\ChildRemovedNotification;
use App\Notifications\MemberWelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

uses(RefreshDatabase::class);

test('a parent is emailed a welcome when they register as a member', function () {
    $this->skipUnlessFortifyHas(Features::registration());
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $member = User::where('email', 'test@example.com')->firstOrFail();

    Notification::assertSentTo($member, MemberWelcomeNotification::class, function ($notification, array $channels): bool {
        return in_array('mail', $channels, true);
    });
});

test('a parent is emailed when they add a child in the portal', function () {
    Notification::fake();

    $parent = User::factory()->create();

    $this->actingAs($parent)
        ->post(route('portal.children.store'), [
            'first_name' => 'Amara',
            'last_name' => 'Okafor',
            'date_of_birth' => now()->subYears(10)->toDateString(),
        ])
        ->assertRedirect();

    Notification::assertSentTo($parent, ChildAddedNotification::class, function ($notification, array $channels): bool {
        return in_array('mail', $channels, true);
    });
});

test('a parent is emailed when they remove a child in the portal', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create([
        'first_name' => 'Amara',
        'last_name' => 'Okafor',
    ]);

    Notification::fake();

    $this->actingAs($parent)
        ->delete(route('portal.children.destroy', $child))
        ->assertRedirect();

    Notification::assertSentTo($parent, ChildRemovedNotification::class, function ($notification, array $channels): bool {
        return in_array('mail', $channels, true);
    });
});

test('the member lifecycle notifications all produce an email', function () {
    $member = User::factory()->create();

    $notifications = [
        new MemberWelcomeNotification,
        new ChildAddedNotification('Amara Okafor'),
        new ChildRemovedNotification('Amara Okafor'),
    ];

    foreach ($notifications as $notification) {
        expect($notification->via($member))->toContain('mail')
            ->and($notification->toMail($member))->toBeInstanceOf(MailMessage::class);
    }
});
