<?php

use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\Habit;
use App\Models\HabitMark;
use App\Models\Teaching;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Build a class with a habit, and a student who has a teaching and assessment.
 *
 * @return array{0: Child, 1: Habit, 2: Teaching, 3: Assessment, 4: AssessmentQuestion}
 */
function enrolledStudent(): array
{
    $class = ClassRoom::factory()->create();

    $habit = Habit::factory()->create();
    $class->habits()->attach($habit);

    $teaching = Teaching::factory()->create(['published_at' => now()->subWeek()]);
    $class->teachings()->attach($teaching);

    $assessment = Assessment::factory()->published()->for($teaching)->create();
    $question = AssessmentQuestion::factory()->for($assessment)->multipleChoice()->create();

    $child = Child::factory()->create([
        'class_id' => $class->id,
        'username' => 'ethan',
        'password' => 'secret123',
    ]);

    return [$child, $habit, $teaching, $assessment, $question];
}

test('students sign in with the credentials their parent created', function () {
    [$child] = enrolledStudent();

    $this->post(route('student.login.store'), [
        'username' => 'ethan',
        'password' => 'secret123',
    ])->assertRedirect(route('student.dashboard'));

    $this->assertAuthenticatedAs($child, 'child');
});

test('a wrong student password is rejected', function () {
    enrolledStudent();

    $this->from(route('student.login'))
        ->post(route('student.login.store'), [
            'username' => 'ethan',
            'password' => 'wrong',
        ])
        ->assertSessionHasErrors('username');

    $this->assertGuest('child');
});

test('the student dashboard lists their class teachings', function () {
    [$child] = enrolledStudent();

    $this->actingAs($child, 'child')
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/dashboard')
            ->has('teachings', 1)
            ->where('student.name', $child->fullName()));
});

test('a student cannot open a teaching for another class', function () {
    [$child] = enrolledStudent();
    $other = Teaching::factory()->create(['published_at' => now()->subWeek()]);

    $this->actingAs($child, 'child')
        ->get(route('student.teachings.show', $other))
        ->assertNotFound();
});

test('a student can submit an assignment', function () {
    Storage::fake('local');
    Notification::fake();

    [$child, $habit, $teaching, $assessment, $question] = enrolledStudent();

    $this->actingAs($child, 'child')
        ->post(route('student.assessments.submit', $assessment), [
            'answers' => [(string) $question->id => ['selected_option' => 0]],
        ])
        ->assertRedirect(route('student.dashboard'));

    expect(AssessmentSubmission::query()->where('child_id', $child->id)->count())->toBe(1);
});

test('a student can mark a habit for today', function () {
    [$child, $habit] = enrolledStudent();

    $this->actingAs($child, 'child')
        ->post(route('student.tracker.toggle'), [
            'habit_id' => $habit->id,
            'date' => now()->toDateString(),
        ])
        ->assertRedirect();

    expect(HabitMark::query()->where('child_id', $child->id)->count())->toBe(1);
});

test('a student cannot mark a habit for a past or future day', function () {
    [$child, $habit] = enrolledStudent();

    foreach ([now()->subDay(), now()->addDay()] as $date) {
        $this->actingAs($child, 'child')
            ->post(route('student.tracker.toggle'), [
                'habit_id' => $habit->id,
                'date' => $date->toDateString(),
            ])
            ->assertForbidden();
    }

    expect(HabitMark::query()->count())->toBe(0);
});

test('the student tracker leaves only today editable', function () {
    [$child] = enrolledStudent();

    $this->actingAs($child, 'child')
        ->get(route('student.tracker.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/tracker')
            ->where('tracker.editable_day', now()->day));

    // A different month disables every day.
    $this->actingAs($child, 'child')
        ->get(route('student.tracker.index', ['month' => now()->subMonth()->format('Y-m')]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('tracker.editable_day', null));
});
