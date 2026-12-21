<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QuestionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssessmentQuestionRequest;
use App\Http\Requests\Admin\AssessmentRequest;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\Teaching;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Build assessments and their questions for a teaching.
 */
class AssessmentController extends Controller
{
    /**
     * All assessments with their questions and points totals.
     */
    public function index(): Response
    {
        $assessments = Assessment::query()
            ->with(['teaching:id,title', 'questions'])
            ->latest('id')
            ->get()
            ->map(fn (Assessment $assessment) => $this->present($assessment));

        return Inertia::render('admin/assessments', [
            'assessments' => $assessments,
            'teachings' => Teaching::query()
                ->orderByDesc('published_at')
                ->get(['id', 'title'])
                ->map(fn (Teaching $teaching) => [
                    'id' => $teaching->id,
                    'title' => $teaching->title,
                ]),
            'questionTypes' => array_map(
                fn (QuestionType $type) => ['value' => $type->value, 'label' => $type->label()],
                QuestionType::cases(),
            ),
        ]);
    }

    /**
     * Create a new assessment for a teaching.
     */
    public function store(AssessmentRequest $request): RedirectResponse
    {
        Assessment::create($this->assessmentAttributes($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Assessment created.')]);

        return back();
    }

    /**
     * Update an assessment's details.
     */
    public function update(AssessmentRequest $request, Assessment $assessment): RedirectResponse
    {
        $assessment->update($this->assessmentAttributes($request, $assessment));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Assessment updated.')]);

        return back();
    }

    /**
     * Delete an assessment and its questions.
     */
    public function destroy(Assessment $assessment): RedirectResponse
    {
        $assessment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Assessment removed.')]);

        return back();
    }

    /**
     * Append a question to an assessment.
     */
    public function storeQuestion(AssessmentQuestionRequest $request, Assessment $assessment): RedirectResponse
    {
        $validated = $request->validated();
        $type = QuestionType::from($validated['type']);

        $assessment->questions()->create([
            ...$this->normalizeQuestion($validated, $type),
            'sort_order' => $validated['sort_order'] ?? $this->nextSortOrder($assessment),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Question added.')]);

        return back();
    }

    /**
     * Update an existing question.
     */
    public function updateQuestion(AssessmentQuestionRequest $request, Assessment $assessment, AssessmentQuestion $question): RedirectResponse
    {
        abort_unless($question->assessment_id === $assessment->id, 404);

        $validated = $request->validated();
        $type = QuestionType::from($validated['type']);

        $question->update([
            ...$this->normalizeQuestion($validated, $type),
            'sort_order' => $validated['sort_order'] ?? $question->sort_order,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Question updated.')]);

        return back();
    }

    /**
     * Remove a question from an assessment.
     */
    public function destroyQuestion(Assessment $assessment, AssessmentQuestion $question): RedirectResponse
    {
        abort_unless($question->assessment_id === $assessment->id, 404);

        $question->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Question removed.')]);

        return back();
    }

    /**
     * Persist a new order for an assessment's questions.
     */
    public function reorderQuestions(Request $request, Assessment $assessment): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        // Only reorder questions that actually belong to this assessment.
        $owned = $assessment->questions()->pluck('id')->all();

        DB::transaction(function () use ($validated, $owned): void {
            foreach ($validated['ids'] as $position => $id) {
                if (in_array((int) $id, $owned, true)) {
                    AssessmentQuestion::query()
                        ->whereKey($id)
                        ->update(['sort_order' => $position]);
                }
            }
        });

        return back();
    }

    /**
     * Validate and normalise assessment input.
     *
     * @return array<string, mixed>
     */
    private function assessmentAttributes(AssessmentRequest $request, ?Assessment $assessment = null): array
    {
        $validated = $request->validated();

        // On update the teaching is fixed; drop it if it was not submitted.
        if ($assessment !== null && ! $request->has('teaching_id')) {
            unset($validated['teaching_id']);
        }

        $validated['is_published'] = $request->boolean('is_published');

        return $validated;
    }

    /**
     * Keep only the fields relevant to the chosen question type.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizeQuestion(array $validated, QuestionType $type): array
    {
        return [
            'type' => $type,
            'prompt' => $validated['prompt'],
            'points' => $validated['points'],
            'options' => $type->hasOptions() ? [
                'choices' => array_values($validated['options']['choices']),
                'correct' => (int) $validated['options']['correct'],
            ] : null,
            'max_file_kb' => $type->acceptsFile() ? (int) $validated['max_file_kb'] : null,
            'accepted_types' => $type->acceptsFile() ? $validated['accepted_types'] : null,
        ];
    }

    /**
     * The next display position for a question appended to the assessment.
     */
    private function nextSortOrder(Assessment $assessment): int
    {
        $max = $assessment->questions()->max('sort_order');

        return $max === null ? 0 : (int) $max + 1;
    }

    /**
     * Shape an assessment (with questions) for the builder UI.
     *
     * @return array<string, mixed>
     */
    private function present(Assessment $assessment): array
    {
        return [
            'id' => $assessment->id,
            'teaching_id' => $assessment->teaching_id,
            'teaching_title' => $assessment->teaching?->title,
            'title' => $assessment->title,
            'instructions' => $assessment->instructions,
            'due_at' => $assessment->due_at?->toIso8601String(),
            'is_published' => $assessment->is_published,
            'total_points' => (int) $assessment->questions->sum('points'),
            'questions' => $assessment->questions->map(fn (AssessmentQuestion $question) => [
                'id' => $question->id,
                'type' => $question->type->value,
                'prompt' => $question->prompt,
                'points' => $question->points,
                'sort_order' => $question->sort_order,
                'options' => $question->options,
                'max_file_kb' => $question->max_file_kb,
                'accepted_types' => $question->accepted_types,
            ])->values(),
        ];
    }
}
