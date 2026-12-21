<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teaching;
use App\Models\TeachingCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Create, rename, and remove the categories used to group teachings.
 */
class TeachingCategoryController extends Controller
{
    /**
     * Create a new teaching category.
     */
    public function store(Request $request): RedirectResponse
    {
        TeachingCategory::create($this->validateCategory($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category added.')]);

        return back();
    }

    /**
     * Rename a category and update the teachings that use it.
     */
    public function update(Request $request, TeachingCategory $category): RedirectResponse
    {
        $validated = $this->validateCategory($request, $category);

        $previous = $category->name;

        $category->update($validated);

        // Keep existing teachings pointing at the renamed category.
        if ($previous !== $category->name) {
            Teaching::query()->where('category', $previous)->update(['category' => $category->name]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category renamed.')]);

        return back();
    }

    /**
     * Remove a category, unless teachings still reference it.
     */
    public function destroy(TeachingCategory $category): RedirectResponse
    {
        if (Teaching::query()->where('category', $category->name)->exists()) {
            throw ValidationException::withMessages([
                'name' => __('This category is still used by one or more teachings.'),
            ]);
        }

        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category removed.')]);

        return back();
    }

    /**
     * Validate a unique category name.
     *
     * @return array<string, mixed>
     */
    private function validateCategory(Request $request, ?TeachingCategory $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('teaching_categories', 'name')->ignore($category)],
        ]);
    }
}
