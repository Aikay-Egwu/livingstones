<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manage past events and their gallery images.
 */
class EventController extends Controller
{
    /**
     * Paginated list of events with their gallery images.
     */
    public function index(): Response
    {
        $events = Event::query()
            ->with('images')
            ->orderByDesc('happened_at')
            ->paginate(10)
            ->through(fn (Event $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'description' => $event->description,
                'location' => $event->location,
                'happened_at' => $event->happened_at->toDateString(),
                'images' => $event->images->map(fn (EventImage $image) => [
                    'id' => $image->id,
                    'url' => $image->url(),
                    'caption' => $image->caption,
                ]),
            ]);

        return Inertia::render('admin/events', ['events' => $events]);
    }

    /**
     * Create a new event, storing any uploaded gallery images.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        $event = Event::create($validated);

        $this->storeImages($request, $event);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Event created.')]);

        return back();
    }

    /**
     * Update an event and append any newly uploaded images.
     */
    public function update(Request $request, Event $event): RedirectResponse
    {
        $event->update($this->validateEvent($request, $event));

        $this->storeImages($request, $event);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Event updated.')]);

        return back();
    }

    /**
     * Delete an event, its image records, and the underlying files.
     */
    public function destroy(Event $event): RedirectResponse
    {
        $event->images->each(function (EventImage $image) {
            if (! str_starts_with($image->path, 'http')) {
                Storage::disk('public')->delete($image->path);
            }
        });

        $event->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Event removed.')]);

        return back();
    }

    /**
     * Validate and normalise event input, generating a slug when omitted.
     *
     * @return array<string, mixed>
     */
    private function validateEvent(Request $request, ?Event $event = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('events', 'slug')->ignore($event)],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'happened_at' => ['required', 'date'],
        ]);

        // Keep the existing slug on edit; otherwise derive a unique one from the title.
        if ($event !== null) {
            $validated['slug'] ??= $event->slug;
        }

        $validated['slug'] ??= $this->uniqueSlug($validated['title']);

        return $validated;
    }

    /**
     * Build a URL slug from the title that no other event already uses.
     */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $suffix = 2;

        while (Event::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * Persist any uploaded images against the given event.
     */
    private function storeImages(Request $request, Event $event): void
    {
        $request->validate([
            'images.*' => ['image', 'max:5120'],
        ]);

        $start = (int) $event->images()->max('sort_order');

        foreach ($request->file('images') ?? [] as $index => $file) {
            $event->images()->create([
                'path' => $file->store('events', 'public'),
                'sort_order' => $start + $index + 1,
            ]);
        }
    }
}
