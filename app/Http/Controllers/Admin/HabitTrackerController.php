<?php

namespace App\Http\Controllers\Admin;

use App\Actions\BuildHabitTracker;
use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\TrackerSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Read-only staff view of each student's habit tracker and monthly submissions.
 */
class HabitTrackerController extends Controller
{
    /**
     * Show the habit grid and submission history for the selected student.
     */
    public function index(Request $request, BuildHabitTracker $builder): Response
    {
        /** @var Collection<int, Child> $children */
        $children = Child::query()->with('user:id,name')->orderBy('first_name')->get();

        $child = $this->selectedChild($request, $children);

        return Inertia::render('admin/habit-tracker', [
            'children' => $children->map(fn (Child $child): array => [
                'id' => $child->id,
                'name' => $child->fullName(),
                'parent' => $child->user?->name,
            ]),
            'selectedChildId' => $child?->id,
            'tracker' => $child
                ? ['child_name' => $child->fullName()] + $builder->handle($child, BuildHabitTracker::resolveMonth($request->string('month')->value()))
                : null,
            'submissions' => $child ? $this->submissions($child) : [],
        ]);
    }

    /**
     * Download a tracker photo from private storage.
     */
    public function download(TrackerSubmission $submission): HttpResponse
    {
        abort_unless(Storage::disk('local')->exists($submission->photo_path), 404);

        return Storage::disk('local')->download($submission->photo_path);
    }

    /**
     * Resolve the requested student, defaulting to the first one.
     *
     * @param  Collection<int, Child>  $children
     */
    private function selectedChild(Request $request, Collection $children): ?Child
    {
        return $children->firstWhere('id', $request->integer('child')) ?? $children->first();
    }

    /**
     * Shape submissions with short-lived signed download links.
     *
     * @return Collection<int, array{id: int, month: string, submitted_at: string|null, photo_url: string}>
     */
    private function submissions(Child $child): Collection
    {
        return $child->trackerSubmissions()->orderByDesc('month')->get()
            ->map(fn (TrackerSubmission $submission): array => [
                'id' => $submission->id,
                'month' => $submission->month,
                'submitted_at' => $submission->submitted_at?->toDateString(),
                'photo_url' => URL::temporarySignedRoute(
                    'admin.habit-tracker.download',
                    now()->addMinutes(30),
                    ['submission' => $submission->id],
                ),
            ]);
    }
}
