<?php

namespace App\Http\Controllers\Portal;

use App\Actions\BuildHabitTracker;
use App\Actions\StoreTrackerSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\HabitMarkRequest;
use App\Http\Requests\Portal\TrackerSubmissionRequest;
use App\Models\Child;
use App\Models\TrackerSubmission;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Student accountability tracker: parents mark habits and upload the monthly
 * tracker photo for their own children.
 */
class TrackerController extends Controller
{
    use AuthorizesRequests;

    /**
     * Show the monthly habit calendar for one of the parent's children.
     */
    public function index(Request $request, BuildHabitTracker $builder): Response
    {
        /** @var Collection<int, Child> $children */
        $children = $request->user()->children()->orderBy('first_name')->get();

        $child = $this->selectedChild($request, $children);

        return Inertia::render('portal/tracker', [
            'children' => $children->map(fn (Child $child): array => [
                'id' => $child->id,
                'name' => $child->fullName(),
            ]),
            'selectedChildId' => $child?->id,
            'tracker' => $child
                ? ['child_name' => $child->fullName()] + $builder->handle($child, BuildHabitTracker::resolveMonth($request->string('month')->value()))
                : null,
            'submissions' => $child ? $this->submissions($child) : [],
        ]);
    }

    /**
     * Toggle a habit mark for the child on a given day.
     */
    public function toggle(HabitMarkRequest $request, Child $child): RedirectResponse
    {
        $habitId = (int) $request->validated('habit_id');
        $date = CarbonImmutable::parse((string) $request->validated('date'))->toDateString();

        // A unique triple means an existing mark is simply removed on re-toggle.
        $existing = $child->habitMarks()
            ->where('habit_id', $habitId)
            ->whereDate('date', $date)
            ->first();

        if ($existing !== null) {
            $existing->delete();
        } else {
            $child->habitMarks()->create([
                'habit_id' => $habitId,
                'marked_by_id' => $request->user()?->id,
                'date' => $date,
            ]);
        }

        return back();
    }

    /**
     * Upload (or replace) the child's monthly tracker photo.
     */
    public function storeSubmission(TrackerSubmissionRequest $request, Child $child, StoreTrackerSubmission $store): RedirectResponse
    {
        $store->handle($child, $request->user(), (string) $request->validated('month'), $request->photo());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tracker photo uploaded.')]);

        return back();
    }

    /**
     * Download an uploaded tracker photo from private storage.
     */
    public function download(TrackerSubmission $submission): HttpResponse
    {
        $this->authorize('view', $submission->child);

        abort_unless(Storage::disk('local')->exists($submission->photo_path), 404);

        return Storage::disk('local')->download($submission->photo_path);
    }

    /**
     * Resolve the requested child, defaulting to the first one.
     *
     * @param  Collection<int, Child>  $children
     */
    private function selectedChild(Request $request, Collection $children): ?Child
    {
        return $children->firstWhere('id', $request->integer('child')) ?? $children->first();
    }

    /**
     * Shape the child's tracker submissions with expiring download links.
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
                    'portal.tracker.submissions.download',
                    now()->addMinutes(30),
                    ['submission' => $submission->id],
                ),
            ]);
    }
}
