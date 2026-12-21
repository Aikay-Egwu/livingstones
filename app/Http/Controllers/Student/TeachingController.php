<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use App\Models\Assessment;
use App\Models\Teaching;
use App\Models\TeachingNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lets a student read a class teaching, view its assignments, and keep a
 * personal note against it.
 */
class TeachingController extends Controller
{
    use ResolvesStudent;

    /**
     * Show the full teaching, its assignments, and the student's note.
     */
    public function show(Request $request, Teaching $teaching): Response
    {
        $child = $this->student($request);
        $this->ensureTeachingAvailable($child, $teaching);

        // The student's own note for this teaching, if one exists yet.
        $note = TeachingNote::query()
            ->where('child_id', $child->id)
            ->where('teaching_id', $teaching->id)
            ->value('body');

        return Inertia::render('student/teaching', [
            'student' => $this->studentSummary($child),
            'teaching' => [
                'id' => $teaching->id,
                'title' => $teaching->title,
                'category' => $teaching->category,
                'scripture' => $teaching->scripture,
                'summary' => $teaching->summary,
                'body' => $teaching->body,
                'video_url' => $teaching->video_url,
                'resources' => $teaching->resources ?? [],
                'published_at' => $teaching->published_at?->toDateString(),
                'assignments' => $teaching->assessments()
                    ->where('is_published', true)
                    ->get()
                    ->map(fn (Assessment $assessment): array => [
                        'id' => $assessment->id,
                        'title' => $assessment->title,
                        'due_at' => $assessment->due_at?->toDateString(),
                    ])->values()->all(),
            ],
            'note' => $note ?? '',
        ]);
    }

    /**
     * Create or update the student's personal note for a teaching.
     */
    public function saveNote(Request $request, Teaching $teaching): RedirectResponse
    {
        $child = $this->student($request);
        $this->ensureTeachingAvailable($child, $teaching);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:20000'],
        ]);

        TeachingNote::updateOrCreate(
            ['child_id' => $child->id, 'teaching_id' => $teaching->id],
            ['body' => $validated['body'] ?? ''],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note saved.')]);

        return back();
    }
}
