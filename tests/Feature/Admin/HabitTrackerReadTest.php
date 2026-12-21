<?php

use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\Habit;
use App\Models\TrackerSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('staff can view the habit tracker for a student', function () {
    $class = ClassRoom::factory()->create();
    $class->habits()->attach(Habit::factory()->count(5)->create());

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create(['first_name' => 'Amara', 'last_name' => 'Demo', 'class_id' => $class->id]);
    TrackerSubmission::factory()->create([
        'child_id' => $child->id,
        'submitted_by_id' => $parent->id,
    ]);

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.habit-tracker.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/habit-tracker')
            ->has('children', 1)
            ->where('tracker.child_name', 'Amara Demo')
            ->has('tracker.habits', 5)
            ->has('submissions', 1));
});

test('parents and guests cannot view the administrative tracker', function () {
    $this->get(route('admin.habit-tracker.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('admin.habit-tracker.index'))
        ->assertForbidden();
});
