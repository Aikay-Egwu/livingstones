<?php

use App\Models\Teaching;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the public teaching page never exposes restricted fields', function () {
    $teaching = Teaching::factory()->create([
        'slug' => 'guarded-lesson',
        'body' => '<p>Secret lesson notes.</p>',
        'video_url' => 'https://www.youtube.com/watch?v=abc123',
        'resources' => [['title' => 'Notes', 'url' => 'https://example.com/notes.pdf']],
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('teachings.show', $teaching))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('marketing/teaching')
            ->where('teaching.slug', 'guarded-lesson')
            ->missing('teaching.body')
            ->missing('teaching.video_url')
            ->missing('teaching.resources'));
});

test('the public teaching page response body contains no restricted content', function () {
    $teaching = Teaching::factory()->create([
        'slug' => 'no-leak',
        'body' => '<p>Confidential material.</p>',
        'published_at' => now()->subDay(),
    ]);

    $response = $this->get(route('teachings.show', $teaching))->assertOk();

    // The raw HTML must not carry the lesson body anywhere in the page data.
    $response->assertDontSee('Confidential material.', escape: false);
});

test('guests are redirected to sign in before reaching the member lesson', function () {
    $teaching = Teaching::factory()->create(['published_at' => now()->subDay()]);

    $this->get(route('portal.teachings.show', $teaching))
        ->assertRedirect(route('login'));
});
