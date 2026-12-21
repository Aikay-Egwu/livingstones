<?php

namespace App\Http\Controllers\Portal;

use App\Actions\SubmitAssessment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\AssessmentSubmissionRequest;
use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\Child;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Member portal for completing assessments assigned to a parent's children.
 */
class AssessmentController extends Controller
{
    use AuthorizesRequests;

    /**
     * List the parent's children alongside the assessments they can complete.
     */
    public function index(Request $request): Response
    {
        $children = $request->user()
            ->children()
            ->with('classRoom:id,name')
            ->orderBy('first_name')
            ->get();

        // Published assessments are available to every child.
        $assessments = Assessment::query()
            ->where('is_published', true)
            ->with('teaching:id,title')
            ->withCount('questions')
            ->orderBy('due_at')
            ->orderBy('id')
            ->get();

        // Existing submissions for this parent's children, keyed "child:assessment".
        $submissions = AssessmentSubmission::query()
            ->whereIn('child_id', $children->pluck('id'))
            ->get()
            ->mapWithKeys(fn (AssessmentSubmission $submission) => [
                "{$submission->child_id}:{$submission->assessment_id}" => $submission->status->value,
            ]);

        return Inertia::render('portal/assessments', [
            'children' => $children->map(fn (Child $child) => [
                'id' => $child->id,
                'name' => $child->fullName(),
                'class_name' => $child->classRoom?->name,
            ]),
            'assessments' => $assessments->map(fn (Assessment $assessment) => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'teaching_title' => $assessment->teaching?->title,
                'due_at' => $assessment->due_at?->toDateString(),
                'question_count' => $assessment->questions_count,
            ]),
            'submissions' => $submissions,
        ]);
    }

    /**
     * Show the answer sheet for a single child and assessment.
     */
    public function show(Assessment $assessment, Child $child): Response|RedirectResponse
    {
        $this->authorize('view', $child);
        $this->ensurePublished($assessment);

        if ($this->alreadySubmitted($assessment, $child)) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('This assessment has already been submitted.')]);

            return to_route('portal.assessments.index');
        }

        return Inertia::render('portal/assessment', [
            'child' => ['id' => $child->id, 'name' => $child->fullName()],
            'assessment' => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'instructions' => $assessment->instructions,
                'due_at' => $assessment->due_at?->toDateString(),
                'questions' => $assessment->questions->map(fn (AssessmentQuestion $question) => [
                    'id' => $question->id,
                    'type' => $question->type->value,
                    'prompt' => $question->prompt,
                    'points' => $question->points,
                    // Only the choices are exposed — never the correct index.
                    'choices' => $question->type->hasOptions()
                        ? array_values($question->options['choices'] ?? [])
                        : [],
                    'accepted_types' => $question->accepted_types,
                    'max_file_kb' => $question->max_file_kb,
                ])->values(),
            ],
        ]);
    }

    /**
     * Persist the submitted answers for the child.
     */
    public function submit(AssessmentSubmissionRequest $request, Assessment $assessment, Child $child): RedirectResponse
    {
        $this->authorize('view', $child);
        $this->ensurePublished($assessment);

        app(SubmitAssessment::class)->handle(
            $assessment,
            $child,
            $request->user(),
            (array) $request->validated('answers'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Assessment submitted.')]);

        return to_route('portal.assessments.index');
    }

    /**
     * Download an uploaded answer file from private storage.
     */
    public function download(AssessmentAnswer $answer): HttpResponse
    {
        $this->authorize('view', $answer->submission->child);

        abort_if($answer->file_path === null, 404);
        abort_unless(Storage::disk('local')->exists($answer->file_path), 404);

        return Storage::disk('local')->download($answer->file_path);
    }

    /**
     * Only published assessments may be completed.
     */
    private function ensurePublished(Assessment $assessment): void
    {
        abort_unless($assessment->is_published, 404);
    }

    /**
     * Whether the child has already submitted this assessment.
     */
    private function alreadySubmitted(Assessment $assessment, Child $child): bool
    {
        return $assessment->submissions()->where('child_id', $child->id)->exists();
    }
}
