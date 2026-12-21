<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\Teaching;
use App\Models\TeachingCategory;
use App\Services\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Create, edit, publish, and remove weekly teachings.
 */
class TeachingController extends Controller
{
    public function __construct(private readonly HtmlSanitizer $sanitizer) {}

    /**
     * Paginated list of every teaching, published or not.
     */
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->value());

        $teachings = Teaching::query()
            ->with('classRooms:id,name')
            ->when($search, fn ($query) => $query->where('title', 'like', "%{$search}%"))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Teaching $teaching) => [
                'id' => $teaching->id,
                'title' => $teaching->title,
                'slug' => $teaching->slug,
                'category' => $teaching->category,
                'scripture' => $teaching->scripture,
                'summary' => $teaching->summary,
                'body' => $teaching->body,
                'video_url' => $teaching->video_url,
                'resources' => $teaching->resources ?? [],
                'is_featured' => $teaching->is_featured,
                'published_at' => $teaching->published_at?->toDateString(),
                'is_live' => $teaching->published_at !== null && $teaching->published_at->isPast(),
                'class_ids' => $teaching->classRooms->pluck('id')->all(),
                'class_names' => $teaching->classRooms->pluck('name')->all(),
            ]);

        return Inertia::render('admin/teachings', [
            'teachings' => $teachings,
            'categories' => TeachingCategory::query()->orderBy('name')->get(['id', 'name']),
            'classes' => ClassRoom::query()->orderBy('min_age')->orderBy('name')->get(['id', 'name']),
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * Store a new teaching entry and link it to its classes.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTeaching($request);

        $teaching = Teaching::create(Arr::except($validated, 'class_ids'));
        $teaching->classRooms()->sync($validated['class_ids'] ?? []);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teaching created.')]);

        return back();
    }

    /**
     * Update an existing teaching entry and its class links.
     */
    public function update(Request $request, Teaching $teaching): RedirectResponse
    {
        $validated = $this->validateTeaching($request, $teaching);

        $teaching->update(Arr::except($validated, 'class_ids'));
        $teaching->classRooms()->sync($validated['class_ids'] ?? []);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teaching updated.')]);

        return back();
    }

    /**
     * Publish a teaching immediately by stamping its publish date as now.
     */
    public function publish(Teaching $teaching): RedirectResponse
    {
        $teaching->update(['published_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teaching published.')]);

        return back();
    }

    /**
     * Unpublish a teaching so it disappears from the public site.
     */
    public function unpublish(Teaching $teaching): RedirectResponse
    {
        $teaching->update(['published_at' => null]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teaching unpublished.')]);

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
            'resources' => ['nullable', 'array'],
            'resources.*.title' => ['nullable', 'string', 'max:255'],
            'resources.*.url' => ['nullable', 'url', 'max:255'],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
            // Classes the teaching is delivered to; synced to the pivot table.
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['integer', 'exists:classes,id'],
        ]);

        // Keep the existing slug on edit; otherwise derive a unique one from the title.
        if ($teaching !== null) {
            $validated['slug'] ??= $teaching->slug;
        }

        $validated['slug'] ??= $this->uniqueSlug($validated['title']);

        $validated['is_featured'] = $request->boolean('is_featured');

        // Both columns are NOT NULL, so empty input is stored as an empty string.
        $validated['summary'] ??= '';

        // Rich text is sanitized against an allowlist before it is stored.
        $validated['body'] = $this->sanitizer->clean($validated['body'] ?? '');
        $validated['resources'] = $this->normalizeResources($validated['resources'] ?? []);
        $validated['class_ids'] = array_map('intval', $validated['class_ids'] ?? []);

        return $validated;
    }

    /**
     * Keep only complete resource links and re-index the list.
     *
     * @return array<int, array{title: string, url: string}>
     */
    private function normalizeResources(mixed $resources): array
    {
        if (! is_array($resources)) {
            return [];
        }

        $clean = [];

        foreach ($resources as $resource) {
            if (! is_array($resource)) {
                continue;
            }

            $title = trim((string) ($resource['title'] ?? ''));
            $url = trim((string) ($resource['url'] ?? ''));

            if ($title === '' || $url === '') {
                continue;
            }

            $clean[] = ['title' => $title, 'url' => $url];
        }

        return $clean;
    }

    /**
     * Build a URL slug from the title that no other teaching already uses.
     */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $suffix = 2;

        while (Teaching::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
