<?php

use App\Models\Event;
use App\Models\Teaching;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** An admin able to reach the manage-content routes. */
function admin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

test('updating a teaching keeps its existing slug when none is submitted', function () {
    $teaching = Teaching::factory()->create(['title' => 'Old Title']);

    $this->actingAs(admin())
        ->patch(route('admin.teachings.update', $teaching), [
            'title' => 'A Brand New Title',
            'category' => 'Prayer',
        ])
        ->assertRedirect();

    // The public URL must stay stable even though the title changed.
    expect($teaching->fresh()->slug)->toBe($teaching->slug);
});

test('creating a teaching derives a unique slug from the title', function () {
    Teaching::factory()->create(['slug' => 'walking-in-faith']);

    $this->actingAs(admin())
        ->post(route('admin.teachings.store'), [
            'title' => 'Walking in Faith',
            'category' => 'Prayer',
        ])
        ->assertRedirect();

    expect(Teaching::query()->where('title', 'Walking in Faith')->value('slug'))
        ->toBe('walking-in-faith-2');
});

test('updating an event keeps its existing slug when none is submitted', function () {
    $event = Event::factory()->create();

    $this->actingAs(admin())
        ->patch(route('admin.events.update', $event), [
            'title' => 'Renamed Gathering',
            'happened_at' => now()->toDateString(),
        ])
        ->assertRedirect();

    expect($event->fresh()->slug)->toBe($event->slug);
});
