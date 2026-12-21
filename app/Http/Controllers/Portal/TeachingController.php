<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Teaching;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Member-only access to the full lesson content of a teaching.
 */
class TeachingController extends Controller
{
    use AuthorizesRequests;

    /**
     * Signed download links stay valid for this many minutes.
     */
    private const DOWNLOAD_TTL_MINUTES = 30;

    /**
     * Published teachings listed for quick access from the portal.
     */
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->value());

        $teachings = Teaching::query()
            ->published()
            ->when($search, fn ($query) => $query->where('title', 'like', "%{$search}%"))
            ->orderByDesc('published_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Teaching $teaching) => [
                'id' => $teaching->id,
                'title' => $teaching->title,
                'slug' => $teaching->slug,
                'category' => $teaching->category,
                'summary' => $teaching->summary,
                'published_at' => $teaching->published_at?->toDateString(),
            ]);

        return Inertia::render('portal/teachings', [
            'teachings' => $teachings,
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * The full lesson: notes, video, and downloadable resources.
     */
    public function show(Request $request, Teaching $teaching): Response
    {
        $this->authorize('viewRestricted', $teaching);

        // Only published teachings are available, even to members.
        abort_unless($teaching->published_at !== null && $teaching->published_at->lte(now()), 404);

        return Inertia::render('portal/teaching', [
            'teaching' => [
                'id' => $teaching->id,
                'title' => $teaching->title,
                'category' => $teaching->category,
                'scripture' => $teaching->scripture,
                'summary' => $teaching->summary,
                'body' => $teaching->body,
                'video_url' => $teaching->video_url,
                'video_embed_url' => $this->embedUrl($teaching->video_url),
                'published_at' => $teaching->published_at->toDateString(),
                'resources' => $this->signedResources($teaching),
            ],
        ]);
    }

    /**
     * Redirect an authorised, unexpired signed request to the resource URL.
     */
    public function download(Teaching $teaching, int $index): RedirectResponse
    {
        $this->authorize('viewRestricted', $teaching);

        $resource = ($teaching->resources ?? [])[$index] ?? null;

        if (! is_array($resource) || empty($resource['url'])) {
            throw ValidationException::withMessages([
                'resource' => __('That resource is not available.'),
            ]);
        }

        return redirect()->away((string) $resource['url']);
    }

    /**
     * Attach a signed, expiring download URL to each resource link.
     *
     * @return array<int, array{title: string, url: string}>
     */
    private function signedResources(Teaching $teaching): array
    {
        $resources = [];

        foreach ($teaching->resources ?? [] as $index => $resource) {
            $resources[] = [
                'title' => $resource['title'],
                'url' => URL::temporarySignedRoute(
                    'portal.teachings.download',
                    now()->addMinutes(self::DOWNLOAD_TTL_MINUTES),
                    ['teaching' => $teaching->id, 'index' => $index],
                ),
            ];
        }

        return $resources;
    }

    /**
     * Convert a YouTube or Vimeo watch URL into an embeddable URL.
     */
    private function embedUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        $host = (string) (parse_url($url, PHP_URL_HOST) ?: '');
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        if (str_contains($host, 'youtube.com')) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

            // `v` may be an array if the URL is malformed; fall back to the path.
            $candidate = $query['v'] ?? $path;
            $video = is_string($candidate) ? $candidate : $path;

            return $video !== '' ? "https://www.youtube.com/embed/{$video}" : null;
        }

        if ($host === 'youtu.be' && $path !== '') {
            return "https://www.youtube.com/embed/{$path}";
        }

        if (str_contains($host, 'vimeo.com') && $path !== '') {
            return "https://player.vimeo.com/video/{$path}";
        }

        return null;
    }
}
