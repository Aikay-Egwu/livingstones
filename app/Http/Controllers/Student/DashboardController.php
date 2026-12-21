<?php

namespace App\Http\Controllers\Student;

use App\Actions\BuildHabitTracker;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Models\Assessment;
use App\Models\AssessmentSubmission;
use App\Models\Teaching;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Student landing page: their class teachings, today's habit tasks, and the
 * assignments waiting to be completed.
 */
class DashboardController extends Controller
{
    use ResolvesStudent;

    /**
     * Show the student's teachings and today's tasks.
     */
    public function __invoke(Request $request, BuildHabitTracker $builder): Response
    {
        $child = $this->student($request);

        // Teachings delivered to the student's class.
        $teachings = $child->teachings()
            ->published()
            ->with(['assessments' => fn ($query) => $query->where('is_published', true)])
            ->orderByDesc('published_at')
            ->get();

        // Assessment ids the student has already submitted.
        $submitted = AssessmentSubmission::query()
            ->where('child_id', $child->id)
            ->pluck('assessment_id')
            ->all();

        // Today's habit tasks come from the current month's tracker.
        $tracker = $builder->handle($child, CarbonImmutable::now()->startOfMonth());
        $today = (int) now()->day;

        return Inertia::render('student/dashboard', [
            'student' => $this->studentSummary($child),
            'teachings' => $teachings->map(fn (Teaching $teaching): array => [
                'id' => $teaching->id,
                'slug' => $teaching->slug,
                'title' => $teaching->title,
                'category' => $teaching->category,
                'scripture' => $teaching->scripture,
                'summary' => $teaching->summary,
                'published_at' => $teaching->published_at?->toDateString(),
                'assignments' => $teaching->assessments->map(fn (Assessment $assessment): array => [
                    'id' => $assessment->id,
                    'title' => $assessment->title,
                    'due_at' => $assessment->due_at?->toDateString(),
                    'done' => in_array($assessment->id, $submitted, true),
                ])->values()->all(),
            ])->values()->all(),
            'today' => [
                'date' => now()->toDateString(),
                'tasks' => $this->todayTasks($tracker['habits'], $today),
            ],
        ]);
    }

    /**
     * Flatten the tracker habits into today's checklist with done state.
     *
     * @param  array<int, array{id: int, name: string, marked: array<int, int>}>  $habits
     * @return array<int, array{id: int, name: string, done: bool}>
     */
    private function todayTasks(array $habits, int $today): array
    {
        return Collection::make($habits)->map(fn (array $habit): array => [
            'id' => $habit['id'],
            'name' => $habit['name'],
            'done' => in_array($today, $habit['marked'], true),
        ])->values()->all();
    }
}
