<?php

use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\Habit;
use App\Models\HabitMark;
use App\Models\TrackerSubmission;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('guests are redirected to login', function () {
    $this->get(route('portal.tracker.index'))->assertRedirect(route('login'));
});

test('the tracker shows the parent\'s first child and every habit', function () {
    $class = ClassRoom::factory()->create();
    $class->habits()->attach(Habit::factory()->count(5)->create());

    $parent = User::factory()->create();
    Child::factory()->for($parent)->create(['first_name' => 'Ethan', 'last_name' => 'Demo', 'class_id' => $class->id]);
    Child::factory()->create();

    $this->actingAs($parent)
        ->get(route('portal.tracker.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/tracker')
            ->has('children', 1)
            ->where('tracker.child_name', 'Ethan Demo')
            ->has('tracker.habits', 5));
});

test('a parent cannot mark a habit for another parent\'s child', function () {
    $habit = Habit::factory()->create();
    $stranger = Child::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('portal.tracker.toggle', $stranger), [
            'habit_id' => $habit->id,
            'date' => now()->toDateString(),
        ])
        ->assertForbidden();

    expect(HabitMark::query()->count())->toBe(0);
});

test('toggling a habit creates then removes the mark', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $habit = Habit::factory()->create();
    $payload = ['habit_id' => $habit->id, 'date' => now()->toDateString()];

    $this->actingAs($parent)
        ->post(route('portal.tracker.toggle', $child), $payload)
        ->assertRedirect();

    expect($child->habitMarks()->where('habit_id', $habit->id)->count())->toBe(1);

    // Re-toggling the same circle clears it, keeping the tracker consistent.
    $this->actingAs($parent)
        ->post(route('portal.tracker.toggle', $child), $payload)
        ->assertRedirect();

    expect($child->habitMarks()->where('habit_id', $habit->id)->count())->toBe(0);
});

test('a duplicate mark for the same day is blocked by the unique constraint', function () {
    $child = Child::factory()->create();
    $habit = Habit::factory()->create();
    $date = now()->toDateString();

    HabitMark::factory()->create([
        'child_id' => $child->id,
        'habit_id' => $habit->id,
        'date' => $date,
    ]);

    expect(fn () => HabitMark::factory()->create([
        'child_id' => $child->id,
        'habit_id' => $habit->id,
        'date' => $date,
    ]))->toThrow(QueryException::class);
});

test('several habits can be marked on the same day', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $habits = Habit::factory()->count(3)->create();
    $date = now()->toDateString();

    foreach ($habits as $habit) {
        $this->actingAs($parent)->post(route('portal.tracker.toggle', $child), [
            'habit_id' => $habit->id,
            'date' => $date,
        ]);
    }

    expect($child->habitMarks()->count())->toBe(3);
});

test('the tracker payload reflects marked days and completion', function () {
    $parent = User::factory()->create();
    $class = ClassRoom::factory()->create();
    $child = Child::factory()->for($parent)->create(['class_id' => $class->id]);

    $habit = Habit::factory()->create(['sort_order' => 0]);
    foreach (range(1, 4) as $order) {
        Habit::factory()->create(['sort_order' => $order]);
    }
    $class->habits()->attach(Habit::query()->pluck('id'));

    $month = now()->startOfMonth();
    HabitMark::factory()->create([
        'child_id' => $child->id,
        'habit_id' => $habit->id,
        'date' => $month->toDateString(),
    ]);

    $this->actingAs($parent)
        ->get(route('portal.tracker.index', ['child' => $child->id, 'month' => $month->format('Y-m')]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tracker.habits.0.marked', [1])
            ->where('tracker.total_marks', 1));
});

test('a parent can upload a tracker photo which is stored privately', function () {
    Storage::fake('local');

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->post(route('portal.tracker.submissions.store', $child), [
            'month' => now()->format('Y-m'),
            'photo' => UploadedFile::fake()->image('tracker.jpg', 800, 600),
        ])
        ->assertRedirect();

    $submission = TrackerSubmission::query()->where('child_id', $child->id)->firstOrFail();

    expect($submission->submitted_at)->not->toBeNull()
        ->and(Storage::disk('local')->exists($submission->photo_path))->toBeTrue();
});

test('re-uploading a month replaces the photo and keeps one submission', function () {
    Storage::fake('local');

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $month = now()->format('Y-m');

    $this->actingAs($parent)->post(route('portal.tracker.submissions.store', $child), [
        'month' => $month,
        'photo' => UploadedFile::fake()->image('first.jpg'),
    ]);

    $first = TrackerSubmission::query()->where('child_id', $child->id)->firstOrFail();

    $this->actingAs($parent)->post(route('portal.tracker.submissions.store', $child), [
        'month' => $month,
        'photo' => UploadedFile::fake()->image('second.jpg'),
    ]);

    expect(TrackerSubmission::query()->where('child_id', $child->id)->count())->toBe(1);

    // The superseded photo is removed from the private disk.
    expect(Storage::disk('local')->exists($first->photo_path))->toBeFalse();
});

test('a non-image upload is rejected', function () {
    Storage::fake('local');

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->post(route('portal.tracker.submissions.store', $child), [
            'month' => now()->format('Y-m'),
            'photo' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])
        ->assertSessionHasErrors('photo');

    expect(TrackerSubmission::query()->count())->toBe(0);
});

test('a parent cannot upload a tracker for another parent\'s child', function () {
    Storage::fake('local');

    $stranger = Child::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('portal.tracker.submissions.store', $stranger), [
            'month' => now()->format('Y-m'),
            'photo' => UploadedFile::fake()->image('tracker.jpg'),
        ])
        ->assertForbidden();

    expect(TrackerSubmission::query()->count())->toBe(0);
});

test('a tracker photo is served only through a signed link', function () {
    Storage::fake('local');

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)->post(route('portal.tracker.submissions.store', $child), [
        'month' => now()->format('Y-m'),
        'photo' => UploadedFile::fake()->image('tracker.jpg'),
    ]);

    $submission = TrackerSubmission::query()->where('child_id', $child->id)->firstOrFail();

    // Missing signature: refused.
    $this->actingAs($parent)
        ->get(route('portal.tracker.submissions.download', $submission))
        ->assertForbidden();

    $signed = URL::temporarySignedRoute(
        'portal.tracker.submissions.download',
        now()->addMinutes(5),
        ['submission' => $submission->id],
    );

    $this->actingAs($parent)->get($signed)->assertOk();

    // Another parent cannot use the signed link.
    $this->actingAs(User::factory()->create())->get($signed)->assertForbidden();
});
