<?php

namespace App\Http\Controllers\Portal;

use App\Actions\BuildHabitTracker;
use App\Actions\RecordClassAssignment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreChildRequest;
use App\Http\Requests\Portal\UpdateChildRequest;
use App\Models\Assessment;
use App\Models\AssessmentSubmission;
use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\Teaching;
use App\Notifications\ChildAddedNotification;
use App\Notifications\ChildRemovedNotification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manage the children registered under a parent account.
 */
class ChildController extends Controller
{
    use AuthorizesRequests;

    /**
     * List the parent's registered children and the classes they can pick from.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('portal/children', [
            'children' => $request->user()->children()
                ->with('classRoom:id,name,whatsapp_group')
                ->orderBy('first_name')
                ->get()
                ->map(fn (Child $child) => [
                    'id' => $child->id,
                    'first_name' => $child->first_name,
                    'last_name' => $child->last_name,
                    'age_group' => $child->age_group,
                    'date_of_birth' => $child->date_of_birth?->toDateString(),
                    'class_id' => $child->class_id,
                    'class_name' => $child->classRoom?->name,
                    'class_whatsapp_group' => $child->classRoom?->whatsapp_group,
                    'whatsapp' => $child->whatsapp,
                    'notes' => $child->notes,
                ]),
            'classes' => $this->classOptions(),
        ]);
    }

    /**
     * Register a new child under the parent account.
     */
    public function store(StoreChildRequest $request, RecordClassAssignment $assignment): RedirectResponse
    {
        $this->authorize('create', [Child::class, $request->user()]);

        $child = $request->user()->children()->create($request->validated());

        $assignment->handle($child, assignWhenMissing: true);

        $request->user()->notify(new ChildAddedNotification(
            childName: $child->fullName(),
            className: $child->classRoom?->name,
            monthlyFee: $child->classRoom?->fees,
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Child added.')]);

        return back();
    }

    /**
     * Update an existing child profile.
     */
    public function update(UpdateChildRequest $request, Child $child, RecordClassAssignment $assignment): RedirectResponse
    {
        $this->authorize('update', $child);

        $child->update($request->validated());

        $assignment->handle($child);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Child updated.')]);

        return back();
    }

    /**
     * Per-student page: the child's class teachings, their assignments, and
     * their daily habit tracker.
     */
    public function show(Request $request, Child $child, BuildHabitTracker $builder): Response
    {
        $this->authorize('view', $child);

        $child->load('classRoom:id,name,whatsapp_group');

        // Only published teachings belonging to the child's class are shown.
        $teachings = $child->teachings()
            ->published()
            ->with(['assessments' => fn ($query) => $query->where('is_published', true)])
            ->orderByDesc('published_at')
            ->get();

        // Map the child's existing submissions so each assignment shows its state.
        $submissions = AssessmentSubmission::query()
            ->where('child_id', $child->id)
            ->get()
            ->mapWithKeys(fn (AssessmentSubmission $submission): array => [
                $submission->assessment_id => $submission->status->value,
            ]);

        return Inertia::render('portal/child', [
            'child' => [
                'id' => $child->id,
                'name' => $child->fullName(),
                'age_group' => $child->age_group,
                'class_name' => $child->classRoom?->name,
                'class_whatsapp_group' => $child->classRoom?->whatsapp_group,
                'username' => $child->username,
                'has_login' => $child->hasLogin(),
            ],
            'teachings' => $teachings->map(fn (Teaching $teaching): array => [
                'id' => $teaching->id,
                'title' => $teaching->title,
                'category' => $teaching->category,
                'scripture' => $teaching->scripture,
                'summary' => $teaching->summary,
                'published_at' => $teaching->published_at?->toDateString(),
                'assignments' => $teaching->assessments->map(fn (Assessment $assessment): array => [
                    'id' => $assessment->id,
                    'title' => $assessment->title,
                    'due_at' => $assessment->due_at?->toDateString(),
                    'status' => $submissions[$assessment->id] ?? 'pending',
                ]),
            ]),
            'tracker' => ['child_name' => $child->fullName()] + $builder->handle(
                $child,
                BuildHabitTracker::resolveMonth($request->string('month')->value()),
            ),
        ]);
    }

    /**
     * Create or reset the child's own login credentials.
     */
    public function updateLogin(Request $request, Child $child): RedirectResponse
    {
        $this->authorize('update', $child);

        $validated = $request->validate([
            'username' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('children', 'username')->ignore($child->id)],
            'password' => ['required', 'string', 'min:6', 'max:255'],
        ]);

        $child->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Login details saved.')]);

        return back();
    }

    /**
     * Remove a child profile.
     */
    public function destroy(Child $child): RedirectResponse
    {
        $this->authorize('delete', $child);

        $parent = $child->user;
        $name = $child->fullName();
        $child->delete();

        $parent?->notify(new ChildRemovedNotification($name));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Child removed.')]);

        return back();
    }

    /**
     * Active classes shaped for the class picker.
     *
     * @return Collection<int, array{id: int, name: string, min_age: int, max_age: int}>
     */
    private function classOptions(): Collection
    {
        return ClassRoom::query()
            ->active()
            ->orderBy('min_age')
            ->get(['id', 'name', 'min_age', 'max_age'])
            ->map(fn (ClassRoom $class) => [
                'id' => $class->id,
                'name' => $class->name,
                'min_age' => $class->min_age,
                'max_age' => $class->max_age,
            ]);
    }
}
