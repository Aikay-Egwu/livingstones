<?php

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\User;
use App\Notifications\ChildAddedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('a parent registering a child is assigned the recommended class and it is audited', function () {
    $parent = User::factory()->create();
    $class = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);

    $this->actingAs($parent)->post(route('portal.children.store'), [
        'first_name' => 'Ethan',
        'last_name' => 'Moyo',
        'date_of_birth' => now()->subYears(7)->toDateString(),
        'class_id' => $class->id,
    ])->assertRedirect();

    $child = Child::where('first_name', 'Ethan')->firstOrFail();

    expect($child->class_id)->toBe($class->id);

    // The assignment is recorded as matching the age recommendation.
    $log = AuditLog::where('action', 'class.assigned')
        ->where('subject_id', $child->id)
        ->latest('id')
        ->firstOrFail();

    expect($log->changes['reason'])->toBe('recommended')
        ->and($log->changes['class_id'])->toBe($class->id);
});

test('a parent cannot assign a class their child is not eligible for', function () {
    $parent = User::factory()->create();
    $class = ClassRoom::factory()->create(['min_age' => 13, 'max_age' => 16]);

    $this->actingAs($parent)->post(route('portal.children.store'), [
        'first_name' => 'Ethan',
        'last_name' => 'Moyo',
        'date_of_birth' => now()->subYears(7)->toDateString(),
        'class_id' => $class->id,
    ])->assertSessionHasErrors('class_id');

    expect(Child::where('first_name', 'Ethan')->exists())->toBeFalse();
});

test('a parent cannot move an existing child into an ineligible class', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create([
        'date_of_birth' => now()->subYears(7)->toDateString(),
    ]);
    $teenClass = ClassRoom::factory()->create(['min_age' => 13, 'max_age' => 16]);

    $this->actingAs($parent)->patch(route('portal.children.update', $child), [
        'first_name' => $child->first_name,
        'last_name' => $child->last_name,
        'date_of_birth' => $child->date_of_birth->toDateString(),
        'class_id' => $teenClass->id,
    ])->assertSessionHasErrors('class_id');

    expect($child->fresh()->class_id)->toBeNull();
});

test('staff may override the suggestion and the reason is audited', function () {
    Notification::fake();

    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();
    $teenClass = ClassRoom::factory()->create(['min_age' => 13, 'max_age' => 16]);

    $this->actingAs($staff)->post(route('admin.members.children.store', $parent), [
        'first_name' => 'Ethan',
        'last_name' => 'Moyo',
        'date_of_birth' => now()->subYears(7)->toDateString(),
        'class_id' => $teenClass->id,
    ])->assertRedirect();

    $child = Child::where('first_name', 'Ethan')->firstOrFail();

    expect($child->class_id)->toBe($teenClass->id);

    $log = AuditLog::where('action', 'class.assigned')
        ->where('subject_id', $child->id)
        ->latest('id')
        ->firstOrFail();

    expect($log->changes['reason'])->toBe('overridden');
});

test('the portal children page exposes classes and each child class', function () {
    $parent = User::factory()->create();
    $class = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);
    Child::factory()->for($parent)->create(['class_id' => $class->id]);

    $this->actingAs($parent)
        ->get(route('portal.children.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/children')
            ->has('classes', 1)
            ->where('children.0.class_name', $class->name));
});

test('the admin member page exposes classes for overrides', function () {
    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);

    $this->actingAs($admin)
        ->get(route('admin.members.show', $parent))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/member-detail')
            ->has('classes', 1));
});

test('automatic registration leaves a child unassigned when the eligible class is full', function () {
    Notification::fake();

    $parent = User::factory()->create();
    $class = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8, 'capacity' => 1]);
    Child::factory()->create(['class_id' => $class->id]);

    $this->actingAs($parent)->post(route('portal.children.store'), [
        'first_name' => 'Ethan',
        'last_name' => 'Moyo',
        'date_of_birth' => now()->subYears(7)->toDateString(),
    ])->assertSessionHasNoErrors();

    $child = $parent->children()->firstOrFail();

    expect($child->class_id)->toBeNull()
        ->and($class->children()->count())->toBe(1)
        ->and(AuditLog::query()->where('subject_type', $child->getMorphClass())
            ->where('subject_id', $child->id)->where('action', 'class.assigned')->exists())->toBeFalse();

    Notification::assertSentTo($parent, ChildAddedNotification::class, fn ($notification) => ! isset($notification->toArray($parent)['class']));
});

test('automatic registration assigns the last available place in an eligible class', function () {
    $parent = User::factory()->create();
    $class = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8, 'capacity' => 2]);
    Child::factory()->create(['class_id' => $class->id]);

    $this->actingAs($parent)->post(route('portal.children.store'), [
        'first_name' => 'Ethan',
        'last_name' => 'Moyo',
        'date_of_birth' => now()->subYears(7)->toDateString(),
    ])->assertSessionHasNoErrors();

    $child = $parent->children()->firstOrFail();

    expect($child->class_id)->toBe($class->id)
        ->and($class->children()->count())->toBe(2);
});
