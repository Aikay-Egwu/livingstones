<?php

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\ClassTransitionProposal;
use App\Models\User;
use App\Notifications\ChildClassChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('staff can manually move a child and the from/to classes are audited', function () {
    Notification::fake();

    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();
    $from = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);
    $to = ClassRoom::factory()->create(['min_age' => 9, 'max_age' => 12]);
    $child = Child::factory()->for($parent)->create([
        'date_of_birth' => now()->subYears(9)->toDateString(),
        'class_id' => $from->id,
    ]);

    $this->actingAs($staff)->post(
        route('admin.members.children.reassign', [$parent, $child]),
        ['class_id' => $to->id],
    )->assertRedirect();

    expect($child->fresh()->class_id)->toBe($to->id);

    $log = AuditLog::where('action', 'class.transitioned')
        ->where('subject_id', $child->id)
        ->latest('id')
        ->firstOrFail();

    expect($log->changes['from_class_id'])->toBe($from->id)
        ->and($log->changes['to_class_id'])->toBe($to->id)
        ->and($log->changes['reason'])->toBe('manual');

    Notification::assertSentTo($parent, ChildClassChangedNotification::class);
});

test('a manual move into a full class is rejected', function () {
    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();
    $from = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);
    $full = ClassRoom::factory()->create(['min_age' => 9, 'max_age' => 12, 'capacity' => 1]);
    Child::factory()->create(['class_id' => $full->id]);
    $child = Child::factory()->for($parent)->create([
        'date_of_birth' => now()->subYears(9)->toDateString(),
        'class_id' => $from->id,
    ]);

    $this->actingAs($staff)->post(
        route('admin.members.children.reassign', [$parent, $child]),
        ['class_id' => $full->id],
    )->assertSessionHasErrors('class_id');

    expect($child->fresh()->class_id)->toBe($from->id);
});

test('parents cannot access the transition review queue', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.transitions.index'))
        ->assertForbidden();
});

test('approving a proposal moves the child, notifies the parent, and records the decision', function () {
    Notification::fake();

    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();
    $from = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);
    $to = ClassRoom::factory()->create(['min_age' => 9, 'max_age' => 12]);
    $child = Child::factory()->for($parent)->create([
        'date_of_birth' => now()->subYears(9)->toDateString(),
        'class_id' => $from->id,
    ]);
    $proposal = ClassTransitionProposal::factory()->create([
        'child_id' => $child->id,
        'from_class_id' => $from->id,
        'to_class_id' => $to->id,
    ]);

    $this->actingAs($staff)
        ->post(route('admin.transitions.approve', $proposal))
        ->assertRedirect();

    expect($child->fresh()->class_id)->toBe($to->id)
        ->and($proposal->fresh()->status)->toBe(ClassTransitionProposal::STATUS_APPROVED)
        ->and($proposal->fresh()->reviewed_by_id)->toBe($staff->id)
        ->and($proposal->fresh()->reviewed_at)->not->toBeNull();

    Notification::assertSentTo($parent, ChildClassChangedNotification::class);
});

test('rejecting a proposal records the decision without moving the child', function () {
    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();
    $from = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);
    $to = ClassRoom::factory()->create(['min_age' => 9, 'max_age' => 12]);
    $child = Child::factory()->for($parent)->create([
        'date_of_birth' => now()->subYears(9)->toDateString(),
        'class_id' => $from->id,
    ]);
    $proposal = ClassTransitionProposal::factory()->create([
        'child_id' => $child->id,
        'from_class_id' => $from->id,
        'to_class_id' => $to->id,
    ]);

    $this->actingAs($staff)
        ->post(route('admin.transitions.reject', $proposal))
        ->assertRedirect();

    expect($child->fresh()->class_id)->toBe($from->id)
        ->and($proposal->fresh()->status)->toBe(ClassTransitionProposal::STATUS_REJECTED);
});

test('the reconcile command proposes a move for an aged-out child without moving them', function () {
    $parent = User::factory()->create();
    $from = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);
    $to = ClassRoom::factory()->create(['min_age' => 9, 'max_age' => 12]);
    $child = Child::factory()->for($parent)->create([
        'date_of_birth' => now()->subYears(9)->toDateString(),
        'class_id' => $from->id,
    ]);

    $this->artisan('classes:reconcile-transitions')->assertSuccessful();

    // The child is never moved automatically.
    expect($child->fresh()->class_id)->toBe($from->id);

    $proposal = ClassTransitionProposal::where('child_id', $child->id)->firstOrFail();

    expect($proposal->status)->toBe(ClassTransitionProposal::STATUS_PENDING)
        ->and($proposal->from_class_id)->toBe($from->id)
        ->and($proposal->to_class_id)->toBe($to->id);
});

test('the reconcile command skips children who still fit their class', function () {
    $from = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);
    $child = Child::factory()->create([
        'date_of_birth' => now()->subYears(7)->toDateString(),
        'class_id' => $from->id,
    ]);

    $this->artisan('classes:reconcile-transitions')->assertSuccessful();

    expect(ClassTransitionProposal::where('child_id', $child->id)->exists())->toBeFalse();
});

test('the reconcile command does not duplicate a pending proposal', function () {
    $from = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);
    $to = ClassRoom::factory()->create(['min_age' => 9, 'max_age' => 12]);
    $child = Child::factory()->create([
        'date_of_birth' => now()->subYears(9)->toDateString(),
        'class_id' => $from->id,
    ]);
    ClassTransitionProposal::factory()->create([
        'child_id' => $child->id,
        'from_class_id' => $from->id,
        'to_class_id' => $to->id,
    ]);

    $this->artisan('classes:reconcile-transitions')->assertSuccessful();

    expect(ClassTransitionProposal::where('child_id', $child->id)->count())->toBe(1);
});
