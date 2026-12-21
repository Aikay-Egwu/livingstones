<?php

use App\Mail\NewsletterConfirmationMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('a guest can subscribe and a confirmation is queued', function () {
    Mail::fake();

    $this->post(route('newsletter.store'), ['email' => 'Guest@Example.com'])
        ->assertRedirect();

    $subscriber = NewsletterSubscriber::query()->where('email', 'guest@example.com')->firstOrFail();

    expect($subscriber->status)->toBe(NewsletterSubscriber::STATUS_PENDING)
        ->and($subscriber->source)->toBe('website');

    Mail::assertQueued(NewsletterConfirmationMail::class);
});

test('confirming by token activates the subscription', function () {
    $subscriber = NewsletterSubscriber::factory()->create(['confirmation_token' => 'confirm-token']);

    $this->get(route('newsletter.confirm', 'confirm-token'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('marketing/newsletter-status')
            ->where('status', 'confirmed'));

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriber::STATUS_CONFIRMED)
        ->and($subscriber->fresh()->confirmed_at)->not->toBeNull();
});

test('an unknown confirmation token reports an invalid status', function () {
    $this->get(route('newsletter.confirm', 'missing-token'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('marketing/newsletter-status')
            ->where('status', 'invalid'));
});

test('unsubscribing by link marks the subscriber unsubscribed', function () {
    $subscriber = NewsletterSubscriber::factory()->confirmed()->create(['confirmation_token' => 'unsub-token']);

    $this->get(route('newsletter.unsubscribe', 'unsub-token'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('status', 'unsubscribed'));

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriber::STATUS_UNSUBSCRIBED)
        ->and($subscriber->fresh()->unsubscribed_at)->not->toBeNull();
});

test('one-click unsubscribe returns no content and unsubscribes', function () {
    $subscriber = NewsletterSubscriber::factory()->confirmed()->create(['confirmation_token' => 'one-click-token']);

    $this->post(route('newsletter.unsubscribe.one-click', 'one-click-token'))
        ->assertNoContent();

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriber::STATUS_UNSUBSCRIBED);
});

test('guests can browse the archive of sent campaigns only', function () {
    NewsletterCampaign::factory()->sent()->create(['subject' => 'Sent One']);
    NewsletterCampaign::factory()->create(['subject' => 'Draft One']);

    $this->get(route('newsletter.archive'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('marketing/newsletter')
            ->has('campaigns.data', 1)
            ->where('campaigns.data.0.subject', 'Sent One'));
});

test('a sent campaign is readable by slug but a draft is not', function () {
    $sent = NewsletterCampaign::factory()->sent()->create(['slug' => 'sent-one', 'subject' => 'Sent One']);

    $this->get(route('newsletter.show', $sent))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('marketing/newsletter-show')
            ->where('campaign.subject', 'Sent One'));

    $draft = NewsletterCampaign::factory()->create(['slug' => 'draft-one']);

    $this->get(route('newsletter.show', $draft))->assertNotFound();
});
