<?php

use App\Models\AcademicRecord;
use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\Child;
use App\Models\User;
use App\Notifications\AssessmentSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Build a published assessment containing one of each question type.
 *
 * @return array{0: Assessment, 1: AssessmentQuestion, 2: AssessmentQuestion, 3: AssessmentQuestion}
 */
function phase10Assessment(): array
{
    $assessment = Assessment::factory()->published()->create();

    $choice = AssessmentQuestion::factory()->for($assessment)->multipleChoice()->create(['sort_order' => 0]);
    $text = AssessmentQuestion::factory()->for($assessment)->create(['sort_order' => 1]);
    $upload = AssessmentQuestion::factory()->for($assessment)->fileUpload()->create(['sort_order' => 2]);

    return [$assessment, $choice, $text, $upload];
}

test('guests are redirected to login', function () {
    $this->get(route('portal.assessments.index'))->assertRedirect(route('login'));
});

test('the portal lists assessments for the parent only', function () {
    phase10Assessment();

    $parent = User::factory()->create();
    Child::factory()->for($parent)->create();
    Child::factory()->create();

    $this->actingAs($parent)
        ->get(route('portal.assessments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/assessments')
            ->has('children', 1)
            ->has('assessments', 1));
});

test('unpublished assessments are hidden from the portal', function () {
    Assessment::factory()->create();

    $parent = User::factory()->create();

    $this->actingAs($parent)
        ->get(route('portal.assessments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('assessments', 0));
});

test('a parent cannot open another parent\'s child', function () {
    [$assessment] = phase10Assessment();

    $parent = User::factory()->create();
    $stranger = Child::factory()->create();

    $this->actingAs($parent)
        ->get(route('portal.assessments.show', [$assessment, $stranger]))
        ->assertForbidden();
});

test('an unpublished assessment cannot be opened', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $assessment = Assessment::factory()->create();

    $this->actingAs($parent)
        ->get(route('portal.assessments.show', [$assessment, $child]))
        ->assertNotFound();
});

test('the answer sheet never exposes the correct option', function () {
    [$assessment] = phase10Assessment();

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->get(route('portal.assessments.show', [$assessment, $child]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('portal/assessment')
            ->where('assessment.questions.0.choices', ['First', 'Second'])
            ->missing('assessment.questions.0.correct'));
});

test('a parent can submit an assessment with all three question types', function () {
    Storage::fake('local');
    Notification::fake();

    [$assessment, $choice, $text, $upload] = phase10Assessment();

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->post(route('portal.assessments.submit', [$assessment, $child]), [
            'answers' => [
                (string) $choice->id => ['selected_option' => 1],
                (string) $text->id => ['answer_text' => 'Love, joy, peace.'],
                (string) $upload->id => ['file' => UploadedFile::fake()->create('essay.pdf', 100, 'application/pdf')],
            ],
        ])
        ->assertRedirect(route('portal.assessments.index'));

    $submission = AssessmentSubmission::query()->where('child_id', $child->id)->first();

    expect($submission)->not->toBeNull()
        ->and($submission->submitted_at)->not->toBeNull()
        ->and($submission->answers)->toHaveCount(3);

    // The upload is stored on the private disk, never the public one.
    $answer = $submission->answers()->where('assessment_question_id', $upload->id)->first();
    expect($answer->file_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists($answer->file_path))->toBeTrue();

    expect(AcademicRecord::query()->where('child_id', $child->id)->count())->toBe(1);
    Notification::assertSentTo($parent, AssessmentSubmittedNotification::class);
});

test('a parent cannot submit for another parent\'s child', function () {
    [$assessment] = phase10Assessment();

    $parent = User::factory()->create();
    $stranger = Child::factory()->create();

    $this->actingAs($parent)
        ->post(route('portal.assessments.submit', [$assessment, $stranger]), ['answers' => []])
        ->assertForbidden();
});

test('every question must be answered', function () {
    Storage::fake('local');

    [$assessment, $choice] = phase10Assessment();
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->post(route('portal.assessments.submit', [$assessment, $child]), ['answers' => []])
        ->assertSessionHasErrors("answers.{$choice->id}");

    expect(AssessmentSubmission::query()->count())->toBe(0);
});

test('a choice outside the options is rejected', function () {
    Storage::fake('local');

    [$assessment, $choice, $text, $upload] = phase10Assessment();
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->post(route('portal.assessments.submit', [$assessment, $child]), [
            'answers' => [
                (string) $choice->id => ['selected_option' => 9],
                (string) $text->id => ['answer_text' => 'x'],
                (string) $upload->id => ['file' => UploadedFile::fake()->create('essay.pdf', 100, 'application/pdf')],
            ],
        ])
        ->assertSessionHasErrors("answers.{$choice->id}.selected_option");

    expect(AssessmentSubmission::query()->count())->toBe(0);
});

test('an upload that breaks the type rule is rejected', function () {
    Storage::fake('local');

    [$assessment, $choice, $text, $upload] = phase10Assessment();
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->post(route('portal.assessments.submit', [$assessment, $child]), [
            'answers' => [
                (string) $choice->id => ['selected_option' => 0],
                (string) $text->id => ['answer_text' => 'x'],
                (string) $upload->id => ['file' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream')],
            ],
        ])
        ->assertSessionHasErrors("answers.{$upload->id}.file");

    expect(AssessmentSubmission::query()->count())->toBe(0);
});

test('a submission after the deadline is rejected', function () {
    Storage::fake('local');

    $assessment = Assessment::factory()->published()->create(['due_at' => now()->subDay()]);
    $choice = AssessmentQuestion::factory()->for($assessment)->multipleChoice()->create();

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->post(route('portal.assessments.submit', [$assessment, $child]), [
            'answers' => [(string) $choice->id => ['selected_option' => 0]],
        ])
        ->assertSessionHasErrors('assessment');

    expect(AssessmentSubmission::query()->count())->toBe(0);
});

test('a duplicate submission is rejected', function () {
    Storage::fake('local');

    $assessment = Assessment::factory()->published()->create();
    $choice = AssessmentQuestion::factory()->for($assessment)->multipleChoice()->create();

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $payload = ['answers' => [(string) $choice->id => ['selected_option' => 0]]];

    $this->actingAs($parent)
        ->post(route('portal.assessments.submit', [$assessment, $child]), $payload)
        ->assertRedirect();

    $this->actingAs($parent)
        ->post(route('portal.assessments.submit', [$assessment, $child]), $payload)
        ->assertSessionHasErrors('assessment');

    expect(AssessmentSubmission::query()->count())->toBe(1);
});

test('an uploaded answer is served only through a signed link', function () {
    Storage::fake('local');

    [$assessment, $choice, $text, $upload] = phase10Assessment();
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)->post(route('portal.assessments.submit', [$assessment, $child]), [
        'answers' => [
            (string) $choice->id => ['selected_option' => 0],
            (string) $text->id => ['answer_text' => 'x'],
            (string) $upload->id => ['file' => UploadedFile::fake()->create('essay.pdf', 100, 'application/pdf')],
        ],
    ]);

    $answer = AssessmentAnswer::query()->where('assessment_question_id', $upload->id)->firstOrFail();

    // Missing signature: refused.
    $this->actingAs($parent)
        ->get(route('portal.assessments.download', $answer))
        ->assertForbidden();

    $signed = URL::temporarySignedRoute('portal.assessments.download', now()->addMinutes(5), ['answer' => $answer->id]);

    $this->actingAs($parent)->get($signed)->assertOk();
});

test('a parent cannot download another parent\'s answer', function () {
    Storage::fake('local');

    [$assessment, $choice, $text, $upload] = phase10Assessment();
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)->post(route('portal.assessments.submit', [$assessment, $child]), [
        'answers' => [
            (string) $choice->id => ['selected_option' => 0],
            (string) $text->id => ['answer_text' => 'x'],
            (string) $upload->id => ['file' => UploadedFile::fake()->create('essay.pdf', 100, 'application/pdf')],
        ],
    ]);

    $answer = AssessmentAnswer::query()->where('assessment_question_id', $upload->id)->firstOrFail();

    $signed = URL::temporarySignedRoute('portal.assessments.download', now()->addMinutes(5), ['answer' => $answer->id]);

    $this->actingAs(User::factory()->create())->get($signed)->assertForbidden();
});
