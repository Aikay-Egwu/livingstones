<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teaching;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Create, edit, and publish weekly teachings.
 */
class TeachingController extends Controller
{
    /**
     * Paginated list of every teaching, published or not.
     */
    public function index(): Response
    {
        $teachings = Teaching::query()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->through(fn (Teaching $teaching) => [
                'id' => $teaching->id,
                'title' => $teaching->title,
                'slug' => $teaching->slug,
                'category' => $teaching->category,
                'scripture' => $teaching->scripture,
                'summary' => $teaching->summary,
                'body' => $teaching->body,
                'video_url' => $teaching->video_url,
                'is_featured' => $teaching->is_featured,
                'published_at' => $teaching->published_at?->toDateString(),
            ]);

        return Inertia::render('admin/teachings', [
            'teachings' => $teachings,
            'categories' => Teaching::query()->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    /**
     * Store a new teaching entry.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTeaching($request);

        Teaching::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teaching created.')]);

        return back();
    }

    /**
     * Update an existing teaching entry.
     */
    public function update(Request $request, Teaching $teaching): RedirectResponse
    {
        $teaching->update($this->validateTeaching($request, $teaching));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teaching updated.')]);

        return back();
    }

    /**
     * Delete a teaching entry.
     */
    public function destroy(Teaching $teaching): RedirectResponse
    {
        $teaching->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teaching removed.')]);

        return back();
    }

    /**
     * Validate and normalise teaching input, generating a slug when omitted.
     *
     * @return array<string, mixed>
     */
    private function validateTeaching(Request $request, ?Teaching $teaching = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('teachings', 'slug')->ignore($teaching)],
            'category' => ['required', 'string', 'max:255'],
            'scripture' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
        ]);

        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['title']);
        $validated['is_featured'] = $request->boolean('is_featured');

        return $validated;
    }
}
