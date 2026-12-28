<?php

use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\User;
use App\Notifications\ChildAddedNotification;
use App\Notifications\ChildRemovedNotification;
use App\Notifications\MemberWelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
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
    $class = ClassRoom::factory()->create(['name' => 'Seniors', 'min_age' => 9, 'max_age' => 12, 'fees' => '7.99']);

    $this->actingAs($parent)
        ->post(route('portal.children.store'), [
            'first_name' => 'Amara',
            'last_name' => 'Okafor',
            'date_of_birth' => now()->subYears(10)->toDateString(),
        ])
        ->assertRedirect();

    Notification::assertSentTo($parent, ChildAddedNotification::class, function ($notification, array $channels): bool {
        return in_array('mail', $channels, true)
            && $notification->toArray(User::factory()->make())['class'] === 'Seniors'
            && $notification->toArray(User::factory()->make())['monthly_fee'] === '7.99';
    });
});

test('the new child email includes bank transfer details in html and text only', function () {
    $parent = User::factory()->create(['name' => 'Grace Okafor']);
    $notification = new ChildAddedNotification('Amara Okafor');

    $message = $notification->toMail($parent);
    $markdown = app(Markdown::class);
    $html = (string) $markdown->render('notifications::email', $message->data());
    $text = (string) $markdown->renderText('notifications::email', $message->data());

    expect($html)
        ->toContain('class="email-bank-transfer"')
        ->toContain('class="email-bank-transfer-heading"')
        ->toContain('class="email-bank-transfer-number"')
        ->toContain('Account name:')
        ->toContain('Livingstones Ministry Limited')
        ->toContain('Sort code:')
        ->toContain('08-92-50')
        ->toContain('Account number:')
        ->toContain('63294905')
        ->toContain('Bank:')
        ->toContain('Co-operative bank');

    expect($text)
        ->toContain('Account name: Livingstones Ministry Limited')
        ->toContain('Sort code: 08-92-50')
        ->toContain('Account number: 63294905')
        ->toContain('Bank: Co-operative bank')
        ->not->toContain('<table');

    foreach ([$html, $text] as $content) {
        expect($content)
            ->toContain('Hello Grace Okafor,')
            ->toContain('Amara Okafor has been added')
            ->toContain('Class: Not assigned yet.')
            ->toContain('Set up a Direct Debit')
            ->toContain('Please set up a Direct Debit through your bank using the details below while online payments are unavailable.')
            ->toContain('confirm your child’s monthly fee')
            ->toContain(route('portal.children.index'));
    }

    expect(strpos($html, 'email-bank-transfer-heading'))->toBeLessThan(strpos($html, 'View your children'));

    expect($notification->toArray($parent))->toBe([
        'child' => 'Amara Okafor',
        'actor' => null,
        'message' => 'Amara Okafor has been added to your '.config('app.name').' account.',
    ]);

    $staffNotification = new ChildAddedNotification('Amara Okafor', 'Ministry Staff');

    $staffMessage = $staffNotification->toMail($parent);
    $staffHtml = (string) $markdown->render('notifications::email', $staffMessage->data());

    expect($staffHtml)
        ->toContain('Ministry Staff added Amara Okafor')
        ->toContain('Set up a Direct Debit')
        ->toContain('63294905');
});

test('the child email and direct debit instructions include the assigned class and monthly fee in html and text', function () {
    $parent = User::factory()->create();
    $notification = new ChildAddedNotification('Amara Okafor', className: 'Teens', monthlyFee: '8.99');
    $message = $notification->toMail($parent);
    $markdown = app(Markdown::class);

    foreach ([
        (string) $markdown->render('notifications::email', $message->data()),
        (string) $markdown->renderText('notifications::email', $message->data()),
    ] as $content) {
        expect($content)->toContain('Class: Teens')
            ->toContain('Monthly fee: £8.99')
            ->toContain('Set up a Direct Debit');
        expect(substr_count($content, 'Monthly fee: £8.99'))->toBe(2);
    }

    expect($notification->toArray($parent))->not->toHaveKey('bankTransfer')
        ->toHaveKey('class', 'Teens')
        ->toHaveKey('monthly_fee', '8.99');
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
