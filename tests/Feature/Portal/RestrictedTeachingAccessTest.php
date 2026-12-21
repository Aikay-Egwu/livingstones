<?php

use App\Models\Teaching;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('an unverified member is sent to verify their email', function () {
    $teaching = Teaching::factory()->create(['published_at' => now()->subDay()]);
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('portal.teachings.show', $teaching))
        ->assertRedirect(route('verification.notice'));
});

test('a verified parent receives the full lesson including restricted fields', function () {
    $teaching = Teaching::factory()->create([
        'slug' => 'full-lesson',
        'body' => '<p>Full notes.</p>',
        'video_url' => 'https://www.youtube.com/watch?v=abc123',
        'resources' => [['title' => 'Study notes', 'url' => 'https://example.com/notes.pdf']],
        'published_at' => now()->subDay(),
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('portal.teachings.show', $teaching))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/teaching')
            ->where('teaching.body', '<p>Full notes.</p>')
            ->where('teaching.video_embed_url', 'https://www.youtube.com/embed/abc123')
            // Resource URLs are signed and expiring.
            ->where('teaching.resources.0.title', 'Study notes')
            ->where('teaching.resources.0.url', fn ($url) => str_contains($url, 'signature'))
            ->etc());
});

test('an unpublished teaching is not reachable even by members', function () {
    $teaching = Teaching::factory()->draft()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('portal.teachings.show', $teaching))
        ->assertNotFound();
});

test('a valid signed download URL redirects to the resource', function () {
    $teaching = Teaching::factory()->create([
        'resources' => [['title' => 'Study notes', 'url' => 'https://example.com/notes.pdf']],
        'published_at' => now()->subDay(),
    ]);

    $url = URL::temporarySignedRoute('portal.teachings.download', now()->addMinutes(5), [
        'teaching' => $teaching->id,
        'index' => 0,
    ]);

    $this->actingAs(User::factory()->create())
        ->get($url)
        ->assertRedirect('https://example.com/notes.pdf');
});

test('an expired signed download URL is rejected', function () {
    $teaching = Teaching::factory()->create([
        'resources' => [['title' => 'Study notes', 'url' => 'https://example.com/notes.pdf']],
        'published_at' => now()->subDay(),
    ]);

    $url = URL::temporarySignedRoute('portal.teachings.download', now()->subMinute(), [
        'teaching' => $teaching->id,
        'index' => 0,
    ]);

    $this->actingAs(User::factory()->create())
        ->get($url)
        ->assertForbidden();
});

test('a tampered signed download URL is rejected', function () {
    $teaching = Teaching::factory()->create([
        'resources' => [['title' => 'Study notes', 'url' => 'https://example.com/notes.pdf']],
        'published_at' => now()->subDay(),
    ]);

    $url = URL::temporarySignedRoute('portal.teachings.download', now()->addMinutes(5), [
        'teaching' => $teaching->id,
        'index' => 0,
    ]);

    $this->actingAs(User::factory()->create())
        ->get($url.'tampered')
        ->assertForbidden();
});

test('members see the teachings list in the portal', function () {
    Teaching::factory()->create(['title' => 'Listed Lesson', 'published_at' => now()->subDay()]);

    $this->actingAs(User::factory()->create())
        ->get(route('portal.teachings.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/teachings')
            ->where('teachings.data.0.title', 'Listed Lesson'));
});

test('members can search the portal teachings list by title', function () {
    Teaching::factory()->create(['title' => 'Faith Foundations', 'published_at' => now()->subDay()]);
    Teaching::factory()->create(['title' => 'Prayer Basics', 'published_at' => now()->subDay()]);

    $this->actingAs(User::factory()->create())
        ->get(route('portal.teachings.index', ['search' => 'Faith']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/teachings')
            ->has('teachings.data', 1)
            ->where('teachings.data.0.title', 'Faith Foundations')
            ->where('filters.search', 'Faith'));
});
