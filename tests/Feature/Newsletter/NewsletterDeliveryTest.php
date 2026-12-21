<?php

use App\Actions\ImportNewsletterSubscribers;
use App\Enums\NewsletterSendStatus;
use App\Jobs\SendNewsletterCampaign;
use App\Jobs\SendNewsletterToSubscriber;
use App\Mail\NewsletterCampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSegment;
use App\Models\NewsletterSend;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\NewsletterCampaignSentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

uses(RefreshDatabase::class);

test('the fan-out job creates a delivery per confirmed subscriber and queues each send', function () {
    Bus::fake();
    Notification::fake();

    $staff = User::factory()->staff()->create();
    $campaign = NewsletterCampaign::factory()->create();
    NewsletterSubscriber::factory()->confirmed()->count(3)->create();
    // Pending subscribers are not part of the audience.
    NewsletterSubscriber::factory()->create();

    (new SendNewsletterCampaign($campaign->id))->handle();

    expect(NewsletterSend::query()->count())->toBe(3)
        ->and($campaign->fresh()->status)->toBe(NewsletterCampaign::STATUS_SENT)
        ->and($campaign->fresh()->recipients_count)->toBe(3);

    Bus::assertDispatchedTimes(SendNewsletterToSubscriber::class, 3);
    Notification::assertSentTo($staff, NewsletterCampaignSentNotification::class);
});

test('the fan-out job narrows the audience to the campaign segment', function () {
    Bus::fake();

    $segment = NewsletterSegment::factory()->tagged('prayer')->create();
    $campaign = NewsletterCampaign::factory()->create(['segment_id' => $segment->id]);

    NewsletterSubscriber::factory()->confirmed()->create(['tags' => ['prayer']]);
    NewsletterSubscriber::factory()->confirmed()->create(['tags' => ['giving']]);

    (new SendNewsletterCampaign($campaign->id))->handle();

    expect(NewsletterSend::query()->count())->toBe(1);
});

test('the per-recipient job delivers the mail and records the delivery', function () {
    Mail::fake();

    $subscriber = NewsletterSubscriber::factory()->confirmed()->create(['email' => 'reader@example.com']);
    $send = NewsletterSend::factory()->create(['subscriber_id' => $subscriber->id]);

    (new SendNewsletterToSubscriber($send->id))->handle();

    Mail::assertSent(NewsletterCampaignMail::class, fn (NewsletterCampaignMail $mail) => $mail->hasTo('reader@example.com'));

    expect($send->fresh()->status)->toBe(NewsletterSendStatus::Sent)
        ->and($send->fresh()->sent_at)->not->toBeNull()
        ->and($subscriber->fresh()->last_sent_at)->not->toBeNull();
});

test('an imported subscriber is issued a confirmation token so links work', function () {
    (new ImportNewsletterSubscribers)->handle("email,name\nimported@example.com,Jane\n");

    $subscriber = NewsletterSubscriber::where('email', 'imported@example.com')->first();

    expect($subscriber)->not->toBeNull()
        ->and($subscriber->confirmation_token)->not->toBeEmpty();
});

test('delivery succeeds for an imported subscriber because the token is present', function () {
    Mail::fake();

    (new ImportNewsletterSubscribers)->handle("email,name,status\nreader2@example.com,Reader,confirmed\n");

    $subscriber = NewsletterSubscriber::where('email', 'reader2@example.com')->firstOrFail();
    $send = NewsletterSend::factory()->create(['subscriber_id' => $subscriber->id]);

    // A null token would throw when building the unsubscribe route; the model
    // hook guarantees one, so the send should complete cleanly.
    (new SendNewsletterToSubscriber($send->id))->handle();

    Mail::assertSent(NewsletterCampaignMail::class, fn (NewsletterCampaignMail $mail) => $mail->hasTo('reader2@example.com'));

    expect($send->fresh()->status)->toBe(NewsletterSendStatus::Sent)
        ->and($send->fresh()->error)->toBeNull();
});

test('an unsubscribed subscriber is skipped', function () {
    Mail::fake();

    $subscriber = NewsletterSubscriber::factory()->create(['status' => NewsletterSubscriber::STATUS_UNSUBSCRIBED]);
    $send = NewsletterSend::factory()->create(['subscriber_id' => $subscriber->id]);

    (new SendNewsletterToSubscriber($send->id))->handle();

    Mail::assertNothingSent();
    expect($send->fresh()->status)->toBe(NewsletterSendStatus::Pending);
});

test('a failed delivery is recorded with its error', function () {
    $send = NewsletterSend::factory()->create();

    (new SendNewsletterToSubscriber($send->id))->failed(new RuntimeException('SMTP timeout'));

    expect($send->fresh()->status)->toBe(NewsletterSendStatus::Failed)
        ->and($send->fresh()->error)->toBe('SMTP timeout');
});

test('the open pixel records the first open', function () {
    $send = NewsletterSend::factory()->sent()->create();

    $this->get(route('newsletter.track.open', $send->token))
        ->assertOk()
        ->assertHeader('content-type', 'image/gif');

    expect($send->fresh()->opened_at)->not->toBeNull();
});

test('a tracked click records the click and redirects to the destination', function () {
    $send = NewsletterSend::factory()->sent()->create();

    $this->get(route('newsletter.track.click', ['token' => $send->token, 'url' => 'https://example.com/path']))
        ->assertRedirect('https://example.com/path');

    expect($send->fresh()->clicked_at)->not->toBeNull();
});

test('an unsafe click destination falls back to the site root', function () {
    $send = NewsletterSend::factory()->sent()->create();

    $this->get(route('newsletter.track.click', ['token' => $send->token, 'url' => 'javascript:alert(1)']))
        ->assertRedirect(url('/'));
});

test('the scheduled command dispatches due campaigns only', function () {
    Bus::fake();

    NewsletterCampaign::factory()->create([
        'status' => NewsletterCampaign::STATUS_SCHEDULED,
        'scheduled_at' => now()->subMinute(),
    ]);
    NewsletterCampaign::factory()->create([
        'status' => NewsletterCampaign::STATUS_SCHEDULED,
        'scheduled_at' => now()->addDay(),
    ]);
    NewsletterCampaign::factory()->create();

    $this->artisan('newsletter:dispatch-scheduled')->assertSuccessful();

    Bus::assertDispatchedTimes(SendNewsletterCampaign::class, 1);
});
