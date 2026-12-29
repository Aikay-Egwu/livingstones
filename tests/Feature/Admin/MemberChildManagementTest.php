<?php

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\User;
use App\Notifications\ChildAddedNotification;
use App\Notifications\ChildProfileChangedNotification;
use App\Notifications\ChildRemovedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('staff can add a child to any parent and the parent is notified', function () {
    Notification::fake();

    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();

    $this->actingAs($staff)
        ->post(route('admin.members.children.store', $parent), [
            'first_name' => 'Amara',
            'last_name' => 'Okafor',
            'date_of_birth' => now()->subYears(10)->toDateString(),
        ])
        ->assertRedirect();

    expect($parent->children()->where('first_name', 'Amara')->exists())->toBeTrue();

    Notification::assertSentTo($parent, ChildAddedNotification::class);
});

test('staff cannot register a child in the excluded years', function () {
    $this->travelTo(now()->setDate(2026, 6, 15));
    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();

    $this->actingAs($staff)->post(route('admin.members.children.store', $parent), [
        'first_name' => 'Amara',
        'last_name' => 'Okafor',
        'date_of_birth' => '2023-01-01',
    ])->assertSessionHasErrors('date_of_birth');

    expect($parent->children()->exists())->toBeFalse();

    $this->travelBack();
});

test('staff can update and remove a child on any parent', function () {
    Notification::fake();

    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create(['first_name' => 'Ethan']);

    $this->actingAs($staff)
        ->patch(route('admin.members.children.update', [$parent, $child]), [
            'first_name' => 'Ethaniel',
            'last_name' => $child->last_name,
            'date_of_birth' => $child->date_of_birth->toDateString(),
        ])
        ->assertRedirect();

    expect($child->fresh()->first_name)->toBe('Ethaniel');
    Notification::assertSentTo($parent, ChildProfileChangedNotification::class);

    $this->actingAs($staff)
        ->delete(route('admin.members.children.destroy', [$parent, $child]))
        ->assertRedirect();

    expect(Child::find($child->id))->toBeNull();
    Notification::assertSentTo($parent, ChildRemovedNotification::class);
});

test('a parent cannot use the admin child management routes', function () {
    $parent = User::factory()->create();
    $otherParent = User::factory()->create();

    $this->actingAs($parent)
        ->post(route('admin.members.children.store', $otherParent), [
            'first_name' => 'Amara',
            'last_name' => 'Okafor',
            'date_of_birth' => now()->subYears(10)->toDateString(),
        ])
        ->assertForbidden();
});

test('a child belonging to another member cannot be managed', function () {
    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();
    $child = Child::factory()->create();

    $this->actingAs($staff)
        ->delete(route('admin.members.children.destroy', [$parent, $child]))
        ->assertNotFound();
});

test('child changes made by staff are audited against the acting staff member', function () {
    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();

    $this->actingAs($staff)
        ->post(route('admin.members.children.store', $parent), [
            'first_name' => 'Amara',
            'last_name' => 'Okafor',
            'date_of_birth' => now()->subYears(10)->toDateString(),
        ]);

    $child = $parent->children()->where('first_name', 'Amara')->firstOrFail();

    $log = AuditLog::where('subject_type', $child->getMorphClass())
        ->where('subject_id', $child->id)
        ->where('action', 'created')
        ->firstOrFail();

    expect($log->actor_id)->toBe($staff->id);
});
