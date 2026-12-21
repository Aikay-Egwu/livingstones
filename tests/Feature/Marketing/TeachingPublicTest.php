<?php

use App\Models\Teaching;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests can see the published teachings archive summary', function () {
    $published = Teaching::factory()->create([
        'title' => 'A Published Teaching',
        'summary' => 'A brief summary for guests.',
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('teachings.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('marketing/teachings')
            ->where('teachings.data.0.title', $published->title)
            ->where('teachings.data.0.summary', 'A brief summary for guests.'));
});

test('future-dated teachings are hidden from the archive', function () {
    Teaching::factory()->create([
        'title' => 'Scheduled For Later',
        'published_at' => now()->addWeek(),
    ]);

    $this->get(route('teachings.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('teachings.data', []));
});

test('draft teachings are hidden from the archive', function () {
    Teaching::factory()->draft()->create(['title' => 'Not Ready']);

    $this->get(route('teachings.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('teachings.data', []));
});

test('guests can open a published teaching by slug', function () {
    $teaching = Teaching::factory()->create([
        'slug' => 'open-me',
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('teachings.show', $teaching))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('marketing/teaching')
            ->where('teaching.slug', 'open-me'));
});

test('a future-dated teaching is not reachable by direct URL', function () {
    $teaching = Teaching::factory()->create([
        'slug' => 'too-early',
        'published_at' => now()->addWeek(),
    ]);

    $this->get(route('teachings.show', $teaching))->assertNotFound();
});
