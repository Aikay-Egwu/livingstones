<?php

use App\Jobs\SendNewsletterCampaign;
use App\Mail\NewsletterCampaignMail;
use App\Models\AuditLog;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSegment;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('parents cannot manage the newsletter', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.newsletter.index'))
        ->assertForbidden();
});

test('the dashboard renders subscribers, campaigns, and segments', function () {
    $admin = User::factory()->admin()->create();
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'reader@example.com']);
    NewsletterCampaign::factory()->sent()->create(['subject' => 'March Update']);
    NewsletterSegment::factory()->create(['name' => 'Prayer Team']);

    $this->actingAs($admin)
        ->get(route('admin.newsletter.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/newsletter')
            ->has('subscribers.data', 1)
            ->has('campaigns', 1)
            ->has('segments', 1)
            ->where('stats.confirmed', 1));
});

test('a subscriber can be added manually and the action is audited', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->post(route('admin.newsletter.subscribers.store'), [
            'email' => 'New.Subscriber@Example.com',
            'name' => 'New Subscriber',
            'tags' => ['prayer', 'events'],
        ])
        ->assertRedirect();

    $subscriber = NewsletterSubscriber::query()->where('email', 'new.subscriber@example.com')->firstOrFail();

    expect($subscriber->status)->toBe(NewsletterSubscriber::STATUS_CONFIRMED)
        ->and($subscriber->tags)->toBe(['prayer', 'events'])
        ->and($subscriber->source)->toBe('manual');

    expect(AuditLog::where('action', 'created')
        ->where('subject_type', (new NewsletterSubscriber)->getMorphClass())
        ->exists())->toBeTrue();
});

test('a duplicate subscriber email is rejected', function () {
    NewsletterSubscriber::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.newsletter.subscribers.store'), ['email' => 'taken@example.com'])
        ->assertSessionHasErrors('email');
});

test('a subscriber can be updated and removed', function () {
    $admin = User::factory()->admin()->create();
    $subscriber = NewsletterSubscriber::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.newsletter.subscribers.update', $subscriber), [
            'name' => 'Renamed',
            'tags' => ['youth'],
        ])
        ->assertRedirect();

    expect($subscriber->fresh()->name)->toBe('Renamed');

    $this->actingAs($admin)
        ->delete(route('admin.newsletter.subscribers.destroy', $subscriber))
        ->assertRedirect();

    expect(NewsletterSubscriber::query()->whereKey($subscriber->id)->exists())->toBeFalse();
});

test('a csv import adds valid rows and reports invalid ones', function () {
    $csv = "email,name,tags\njane@example.com,Jane,prayer\nnot-an-email,Bad,\n";

    $this->actingAs(User::factory()->staff()->create())
        ->post(route('admin.newsletter.subscribers.import'), [
            'file' => UploadedFile::fake()->createWithContent('subscribers.csv', $csv),
        ])
        ->assertRedirect();

    expect(NewsletterSubscriber::query()->where('email', 'jane@example.com')->exists())->toBeTrue()
        ->and(NewsletterSubscriber::query()->count())->toBe(1);
});

test('the subscriber export streams a csv and is audited', function () {
    $admin = User::factory()->admin()->create();
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'export-me@example.com']);

    $response = $this->actingAs($admin)->get(route('admin.newsletter.subscribers.export'));

    $response->assertOk();
    expect($response->streamedContent())->toContain('export-me@example.com');
    expect(AuditLog::where('action', 'newsletter.subscribers.export')->exists())->toBeTrue();
});

test('gdpr export returns everything stored for a subscriber', function () {
    $admin = User::factory()->admin()->create();
    $subscriber = NewsletterSubscriber::factory()->confirmed()->create(['email' => 'gdpr@example.com']);

    $this->actingAs($admin)
        ->get(route('admin.newsletter.subscribers.export-data', $subscriber))
        ->assertOk()
        ->assertJsonPath('subscriber.email', 'gdpr@example.com');

    expect(AuditLog::where('action', 'newsletter.subscriber.exported')->exists())->toBeTrue();
});

test('gdpr erase removes the subscriber and is audited', function () {
    $admin = User::factory()->admin()->create();
    $subscriber = NewsletterSubscriber::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.newsletter.subscribers.erase', $subscriber))
        ->assertRedirect();

    expect(NewsletterSubscriber::query()->whereKey($subscriber->id)->exists())->toBeFalse();
    expect(AuditLog::where('action', 'newsletter.subscriber.erased')->exists())->toBeTrue();
});

test('segments can be created, updated, and deleted', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.newsletter.segments.store'), [
            'name' => 'Prayer Team',
            'tag' => 'prayer',
        ])
        ->assertRedirect();

    $segment = NewsletterSegment::query()->where('name', 'Prayer Team')->firstOrFail();
    expect($segment->slug)->toBe('prayer-team');

    $this->actingAs($admin)
        ->patch(route('admin.newsletter.segments.update', $segment), ['status' => 'confirmed'])
        ->assertRedirect();

    expect($segment->fresh()->status)->toBe('confirmed');

    $this->actingAs($admin)
        ->delete(route('admin.newsletter.segments.destroy', $segment))
        ->assertRedirect();

    expect(NewsletterSegment::query()->whereKey($segment->id)->exists())->toBeFalse();
});

test('a campaign is saved as a draft with its body sanitized', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->post(route('admin.newsletter.store'), [
            'subject' => 'Walking in Faith',
            'preview_text' => 'A short preview',
            'body' => '<p>Hello <script>alert(1)</script><strong>world</strong></p>',
        ])
        ->assertRedirect();

    $campaign = NewsletterCampaign::query()->where('subject', 'Walking in Faith')->firstOrFail();

    expect($campaign->status)->toBe(NewsletterCampaign::STATUS_DRAFT)
        ->and($campaign->body)->not->toContain('<script>')
        ->and($campaign->body)->toContain('<strong>world</strong>')
        ->and($campaign->slug)->toBe('walking-in-faith');
});

test('a campaign preview renders the sanitized body', function () {
    $admin = User::factory()->admin()->create();
    $campaign = NewsletterCampaign::factory()->create([
        'body' => '<p>Visible <script>alert(1)</script>text</p>',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.newsletter.preview', $campaign))
        ->assertOk()
        ->assertSee('Visible', false)
        ->assertDontSee('<script>', false);
});

test('a test send is delivered to the requesting staff member', function () {
    Mail::fake();

    $staff = User::factory()->staff()->create();
    $campaign = NewsletterCampaign::factory()->create();

    $this->actingAs($staff)
        ->post(route('admin.newsletter.test', $campaign))
        ->assertRedirect();

    Mail::assertSent(NewsletterCampaignMail::class, fn (NewsletterCampaignMail $mail) => $mail->hasTo($staff->email));
});

test('a campaign can be scheduled for a future time', function () {
    $admin = User::factory()->admin()->create();
    $campaign = NewsletterCampaign::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.newsletter.schedule', $campaign), [
            'scheduled_at' => now()->addDay()->toDateTimeString(),
        ])
        ->assertRedirect();

    expect($campaign->fresh()->status)->toBe(NewsletterCampaign::STATUS_SCHEDULED)
        ->and($campaign->fresh()->scheduled_at)->not->toBeNull();
});

test('scheduling rejects a time in the past', function () {
    $admin = User::factory()->admin()->create();
    $campaign = NewsletterCampaign::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.newsletter.schedule', $campaign), [
            'scheduled_at' => now()->subDay()->toDateTimeString(),
        ])
        ->assertSessionHasErrors('scheduled_at');
});

test('sending queues the batched delivery job', function () {
    Bus::fake();

    $admin = User::factory()->admin()->create();
    $campaign = NewsletterCampaign::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.newsletter.send', $campaign))
        ->assertRedirect();

    Bus::assertDispatched(SendNewsletterCampaign::class);
});

test('an already sent campaign cannot be resent', function () {
    Bus::fake();

    $admin = User::factory()->admin()->create();
    $campaign = NewsletterCampaign::factory()->sent()->create();

    $this->actingAs($admin)
        ->post(route('admin.newsletter.send', $campaign))
        ->assertRedirect();

    Bus::assertNotDispatched(SendNewsletterCampaign::class);
});
