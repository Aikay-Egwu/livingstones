<?php

namespace App\Http\Controllers\Student;

use App\Actions\SubmitAssessment;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Http\Requests\Student\AssessmentSubmissionRequest;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Child;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lets a student complete the published assessments attached to their class
 * teachings.
 */
class AssessmentController extends Controller
{
    use ResolvesStudent;

    /**
     * Show the answer sheet for a single assessment.
     */
    public function show(Request $request, Assessment $assessment): Response|RedirectResponse
    {
        $child = $this->student($request);
        $this->ensureAvailable($child, $assessment);

        if ($assessment->submissions()->where('child_id', $child->id)->exists()) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('You have already submitted this assessment.')]);

            return to_route('student.dashboard');
        }

        return Inertia::render('student/assessment', [
            'student' => $this->studentSummary($child),
            'assessment' => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'instructions' => $assessment->instructions,
                'due_at' => $assessment->due_at?->toDateString(),
                'questions' => $assessment->questions->map(fn (AssessmentQuestion $question): array => [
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
                ])->values()->all(),
            ],
        ]);
    }

    /**
     * Persist the student's submitted answers.
     */
    public function submit(AssessmentSubmissionRequest $request, Assessment $assessment): RedirectResponse
    {
        $child = $this->student($request);
        $this->ensureAvailable($child, $assessment);

        app(SubmitAssessment::class)->handle(
            $assessment,
            $child,
            null,
            (array) $request->validated('answers', []),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Assessment submitted.')]);

        return to_route('student.dashboard');
    }

    /**
     * Only published assessments on a teaching delivered to the student's
     * class may be completed.
     */
    private function ensureAvailable(Child $child, Assessment $assessment): void
    {
        abort_unless($assessment->is_published, 404);

        $assessment->loadMissing('teaching');

        if ($assessment->teaching !== null) {
            $this->ensureTeachingAvailable($child, $assessment->teaching);
        }
    }
}
