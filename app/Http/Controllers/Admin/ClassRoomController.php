<?php

namespace App\Http\Controllers\Admin;

use App\Actions\EnsureNoAgeOverlap;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClassRoomRequest;
use App\Models\ClassRoom;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Create, edit, and remove classes with their age range, fee, teacher, and schedule.
 */
class ClassRoomController extends Controller
{
    /**
     * Paginated list of every class with its teacher and current enrolment.
     */
    public function index(): Response
    {
        $classes = ClassRoom::query()
            ->with('teacher:id,name')
            ->withCount('children')
            ->orderBy('min_age')
            ->orderBy('name')
            ->paginate(15)
            ->through(fn (ClassRoom $class) => [
                'id' => $class->id,
                'name' => $class->name,
                'min_age' => $class->min_age,
                'max_age' => $class->max_age,
                'fees' => $class->fees,
                'whatsapp_group' => $class->whatsapp_group,
                'teacher_id' => $class->teacher_id,
                'teacher_name' => $class->teacher?->name,
                'schedule' => $class->schedule ?? [],
                'capacity' => $class->capacity,
                'is_active' => $class->is_active,
                'children_count' => $class->children_count,
            ]);

        return Inertia::render('admin/classes', [
            'classes' => $classes,
            'teachers' => User::query()
                ->whereIn('role', ['staff', 'admin'])
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name]),
            'days' => ClassRoomRequest::DAYS,
        ]);
    }

    /**
     * Store a new class after confirming its age range does not overlap.
     */
    public function store(ClassRoomRequest $request, EnsureNoAgeOverlap $overlap): RedirectResponse
    {
        $validated = $this->payload($request);

        if ($validated['is_active']) {
            $overlap->handle($validated['min_age'], $validated['max_age']);
        }

        ClassRoom::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class created.')]);

        return back();
    }

    /**
     * Update a class, guarding both age overlap and capacity shrinkage.
     */
    public function update(ClassRoomRequest $request, ClassRoom $classRoom, EnsureNoAgeOverlap $overlap): RedirectResponse
    {
        $validated = $this->payload($request);

        // Capacity may not drop below the number of children already assigned.
        $assigned = $classRoom->children()->count();

        if ($validated['capacity'] < $assigned) {
            throw ValidationException::withMessages([
                'capacity' => __('Capacity cannot be lower than the :count children already assigned.', ['count' => $assigned]),
            ]);
        }

        if ($validated['is_active']) {
            $overlap->handle($validated['min_age'], $validated['max_age'], $classRoom);
        }

        $classRoom->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class updated.')]);

        return back();
    }

    /**
     * Delete a class; assigned children are unassigned via the foreign key.
     */
    public function destroy(ClassRoom $classRoom): RedirectResponse
    {
        $classRoom->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class removed.')]);

        return back();
    }

    /**
     * Normalise validated input into the attributes the model expects.
     *
     * @return array<string, mixed>
     */
    private function payload(ClassRoomRequest $request): array
    {
        $payload = [
            'name' => $request->validated('name'),
            'min_age' => (int) $request->validated('min_age'),
            'max_age' => (int) $request->validated('max_age'),
            'fees' => $request->validated('fees'),
            'teacher_id' => $request->validated('teacher_id'),
            'schedule' => $request->validated('schedule') ?? [],
            'capacity' => (int) $request->validated('capacity'),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->exists('whatsapp_group')) {
            $payload['whatsapp_group'] = $request->validated('whatsapp_group');
        }

        return $payload;
    }
}
