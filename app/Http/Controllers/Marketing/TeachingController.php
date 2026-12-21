<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Teaching;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public archive of weekly teachings with search and category filtering.
 */
class TeachingController extends Controller
{
    /**
     * Paginated, searchable teachings index.
     */
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->value());
        $category = trim($request->string('category')->value());

        $teachings = Teaching::query()
            ->published()
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('summary', 'like', "%{$search}%")
                ->orWhere('scripture', 'like', "%{$search}%")))
            ->when($category, fn ($query) => $query->where('category', $category))
            ->orderByDesc('published_at')
            ->paginate(9)
            ->withQueryString()
            ->through(fn (Teaching $teaching) => $this->summary($teaching));

        return Inertia::render('marketing/teachings', [
            'teachings' => $teachings,
            'categories' => Teaching::query()
                ->published()
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
            'filters' => ['search' => $search, 'category' => $category],
        ]);
    }

    /**
     * A single teaching with related entries from the same category.
     *
     * Only the public summary is returned; the full lesson (body, video, and
     * downloadable resources) is served from the member-only portal route.
     */
    public function show(Teaching $teaching): Response
    {
        // Drafts and future-scheduled teachings must not be reachable by direct URL.
        abort_unless($teaching->published_at !== null && $teaching->published_at->lte(now()), 404);

        $related = Teaching::query()
            ->published()
            ->where('category', $teaching->category)
            ->whereKeyNot($teaching->id)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Teaching $item) => $this->summary($item));

        return Inertia::render('marketing/teaching', [
            // Restricted fields are intentionally omitted to avoid leaking them.
            'teaching' => $this->summary($teaching),
            'related' => $related,
        ]);
    }

    /**
     * Shape a teaching into the summary payload shared by index and show.
     *
     * @return array<string, mixed>
     */
    private function summary(Teaching $teaching): array
    {
        return [
            'id' => $teaching->id,
            'title' => $teaching->title,
            'slug' => $teaching->slug,
            'category' => $teaching->category,
            'scripture' => $teaching->scripture,
            'summary' => $teaching->summary,
            'published_at' => $teaching->published_at?->toIso8601String(),
        ];
    }
}
