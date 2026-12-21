<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\Habit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Create, edit, and remove the habits (daily tasks) assigned to classes.
 */
class HabitController extends Controller
{
    /**
     * List every habit with the classes it is assigned to.
     */
    public function index(): Response
    {
        return Inertia::render('admin/habits', [
            'habits' => Habit::query()
                ->with('classRooms:id,name')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Habit $habit): array => [
                    'id' => $habit->id,
                    'name' => $habit->name,
                    'description' => $habit->description,
                    'sort_order' => $habit->sort_order,
                    'class_ids' => $habit->classRooms->pluck('id')->all(),
                    'class_names' => $habit->classRooms->pluck('name')->all(),
                ]),
            'classes' => ClassRoom::query()->orderBy('min_age')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Create a habit and assign it to the chosen classes.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateHabit($request);

        $habit = Habit::create([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name']),
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'],
        ]);

        $habit->classRooms()->sync($validated['class_ids']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Habit created.')]);

        return back();
    }

    /**
     * Update a habit and its class assignments.
     */
    public function update(Request $request, Habit $habit): RedirectResponse
    {
        $validated = $this->validateHabit($request);

        $habit->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'],
        ]);

        $habit->classRooms()->sync($validated['class_ids']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Habit updated.')]);

        return back();
    }

    /**
     * Remove a habit; its marks and class links are removed by the database.
     */
    public function destroy(Habit $habit): RedirectResponse
    {
        $habit->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Habit removed.')]);

        return back();
    }

    /**
     * Validate habit input and normalise the class assignment list.
     *
     * @return array{name: string, description: string|null, sort_order: int, class_ids: array<int, int>}
     */
    private function validateHabit(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:255'],
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['integer', 'exists:classes,id'],
        ]);

        return [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'class_ids' => array_map('intval', $validated['class_ids'] ?? []),
        ];
    }

    /**
     * Build a URL slug from the habit name that is not already in use.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (Habit::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
