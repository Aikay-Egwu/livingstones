<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public gallery of past events with year-based date filtering.
 */
class EventController extends Controller
{
    /**
     * Past events with their gallery images, optionally filtered by year.
     */
    public function index(Request $request): Response
    {
        $year = trim($request->string('year')->value());

        $events = Event::query()
            ->with('images')
            ->when($year, fn ($query) => $query->whereYear('happened_at', $year))
            ->orderByDesc('happened_at')
            ->get()
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'description' => $event->description,
                'happened_at' => $event->happened_at->toDateString(),
                'location' => $event->location,
                'images' => $event->images->map(fn ($image) => [
                    'id' => $image->id,
                    'url' => $image->url(),
                    'caption' => $image->caption,
                ]),
            ]);

        // Distinct years that actually contain events, for the filter control.
        $years = Event::query()
            ->pluck('happened_at')
            ->map(fn ($date) => Carbon::parse($date)->year)
            ->unique()
            ->sortDesc()
            ->values();

        return Inertia::render('marketing/events', [
            'events' => $events,
            'years' => $years,
            'filters' => ['year' => $year],
        ]);
    }
}
