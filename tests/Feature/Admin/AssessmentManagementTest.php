<?php

use App\Enums\QuestionType;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Teaching;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('parents cannot manage assessments', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.assessments.index'))
        ->assertForbidden();
});

test('staff can create an assessment attached to a teaching', function () {
    $teaching = Teaching::factory()->create();

    $this->actingAs(User::factory()->staff()->create())
        ->post(route('admin.assessments.store'), [
            'teaching_id' => $teaching->id,
            'title' => 'Lesson one review',
            'instructions' => 'Answer every question.',
            'is_published' => true,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('assessments', [
        'teaching_id' => $teaching->id,
        'title' => 'Lesson one review',
        'is_published' => true,
    ]);
});

test('an admin can build an assessment containing all three question types', function () {
    $admin = User::factory()->admin()->create();
    $assessment = Assessment::factory()->for(Teaching::factory()->create())->create();

    $questions = [
        [
            'type' => QuestionType::MultipleChoice->value,
            'prompt' => 'Which book opens the Bible?',
            'points' => 2,
            'options' => ['choices' => ['Genesis', 'Exodus', 'Mark'], 'correct' => 0],
        ],
        [
            'type' => QuestionType::ShortAnswer->value,
            'prompt' => 'Name one fruit of the Spirit.',
            'points' => 1,
        ],
        [
            'type' => QuestionType::FileUpload->value,
            'prompt' => 'Upload your memory verse.',
            'points' => 3,
            'max_file_kb' => 2048,
            'accepted_types' => 'pdf,docx',
        ],
    ];

    foreach ($questions as $payload) {
        $this->actingAs($admin)
            ->post(route('admin.assessments.questions.store', $assessment), $payload)
            ->assertRedirect();
    }

    $stored = $assessment->questions()->get();

    expect($stored)->toHaveCount(3)
        ->and($stored[0]->type)->toBe(QuestionType::MultipleChoice)
        ->and($stored[0]->options)->toBe(['choices' => ['Genesis', 'Exodus', 'Mark'], 'correct' => 0])
        ->and($stored[1]->type)->toBe(QuestionType::ShortAnswer)
        ->and($stored[1]->options)->toBeNull()
        ->and($stored[2]->type)->toBe(QuestionType::FileUpload)
        ->and($stored[2]->max_file_kb)->toBe(2048)
        ->and($stored[2]->accepted_types)->toBe('pdf,docx')
        ->and($stored[2]->sort_order)->toBe(2);
});

test('a multiple choice question needs two choices and a valid correct answer', function () {
    $admin = User::factory()->admin()->create();
    $assessment = Assessment::factory()->create();

    // A single choice and an out-of-range correct index are both rejected.
    $this->actingAs($admin)
        ->post(route('admin.assessments.questions.store', $assessment), [
            'type' => QuestionType::MultipleChoice->value,
            'prompt' => 'Pick one.',
            'points' => 1,
            'options' => ['choices' => ['Only one'], 'correct' => 5],
        ])
        ->assertSessionHasErrors(['options.choices', 'options.correct']);

    expect($assessment->questions()->count())->toBe(0);
});

test('a file upload question requires a size limit and accepted types', function () {
    $admin = User::factory()->admin()->create();
    $assessment = Assessment::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.assessments.questions.store', $assessment), [
            'type' => QuestionType::FileUpload->value,
            'prompt' => 'Upload it.',
            'points' => 1,
        ])
        ->assertSessionHasErrors(['max_file_kb', 'accepted_types']);
});

test('a deadline earlier than the lesson publish date is rejected', function () {
    $admin = User::factory()->admin()->create();
    $teaching = Teaching::factory()->create(['published_at' => now()]);

    $this->actingAs($admin)
        ->post(route('admin.assessments.store'), [
            'teaching_id' => $teaching->id,
            'title' => 'Too early',
            'due_at' => now()->subWeek()->toDateString(),
        ])
        ->assertSessionHasErrors('due_at');

    expect(Assessment::query()->where('title', 'Too early')->exists())->toBeFalse();
});

test('an assessment deadline after the lesson publish date is accepted', function () {
    $admin = User::factory()->admin()->create();
    $teaching = Teaching::factory()->create(['published_at' => now()->subWeek()]);

    $this->actingAs($admin)
        ->post(route('admin.assessments.store'), [
            'teaching_id' => $teaching->id,
            'title' => 'On time',
            'due_at' => now()->addWeek()->toDateString(),
        ])
        ->assertSessionHasNoErrors();

    expect(Assessment::query()->where('title', 'On time')->exists())->toBeTrue();
});

test('questions can be reordered', function () {
    $admin = User::factory()->admin()->create();
    $assessment = Assessment::factory()->create();

    $first = AssessmentQuestion::factory()->for($assessment)->create(['sort_order' => 0]);
    $second = AssessmentQuestion::factory()->for($assessment)->create(['sort_order' => 1]);
    $third = AssessmentQuestion::factory()->for($assessment)->create(['sort_order' => 2]);

    $this->actingAs($admin)
        ->post(route('admin.assessments.questions.reorder', $assessment), [
            'ids' => [$third->id, $first->id, $second->id],
        ])
        ->assertRedirect();

    expect($third->fresh()->sort_order)->toBe(0)
        ->and($first->fresh()->sort_order)->toBe(1)
        ->and($second->fresh()->sort_order)->toBe(2);
});

test('a question cannot be updated through another assessment', function () {
    $admin = User::factory()->admin()->create();
    $assessment = Assessment::factory()->create();
    $other = Assessment::factory()->create();
    $question = AssessmentQuestion::factory()->for($other)->create();

    $this->actingAs($admin)
        ->patch(route('admin.assessments.questions.update', [$assessment, $question]), [
            'type' => QuestionType::ShortAnswer->value,
            'prompt' => 'Hijacked',
            'points' => 1,
        ])
        ->assertNotFound();
});

test('the index exposes assessments with their points total', function () {
    $admin = User::factory()->admin()->create();
    $assessment = Assessment::factory()->create(['title' => 'Tallied']);
    AssessmentQuestion::factory()->for($assessment)->create(['points' => 2, 'options' => null]);
    AssessmentQuestion::factory()->for($assessment)->create(['points' => 3, 'options' => null]);

    $this->actingAs($admin)
        ->get(route('admin.assessments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/assessments')
            ->where('assessments.0.title', 'Tallied')
            ->where('assessments.0.total_points', 5));
});

test('creating an assessment writes to the audit log', function () {
    $teaching = Teaching::factory()->create();

    $this->actingAs(User::factory()->staff()->create())
        ->post(route('admin.assessments.store'), [
            'teaching_id' => $teaching->id,
            'title' => 'Audited assessment',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'created',
        'subject_type' => (new Assessment)->getMorphClass(),
    ]);
});
