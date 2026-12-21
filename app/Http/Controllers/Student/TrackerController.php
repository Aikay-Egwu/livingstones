<?php

namespace App\Http\Controllers\Student;

use App\Actions\BuildHabitTracker;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Concerns\ResolvesStudent;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lets a student check off their own daily habit tasks.
 */
class TrackerController extends Controller
{
    use ResolvesStudent;

    /**
     * Show the student's monthly habit grid.
     */
    public function index(Request $request, BuildHabitTracker $builder): Response
    {
        $child = $this->student($request);

        $month = BuildHabitTracker::resolveMonth($request->string('month')->value());

        // Students may only tick today's column, so the grid knows which day
        // (if any) to leave editable. Viewing another month disables them all.
        $today = CarbonImmutable::now();
        $editableDay = $month->isSameMonth($today) ? $today->day : null;

        return Inertia::render('student/tracker', [
            'student' => $this->studentSummary($child),
            'tracker' => ['child_name' => $child->fullName(), 'editable_day' => $editableDay] + $builder->handle(
                $child,
                $month,
            ),
        ]);
    }

    /**
     * Toggle a habit mark for the student on a given day.
     */
    public function toggle(Request $request): RedirectResponse
    {
        $child = $this->student($request);

        $validated = $request->validate([
            'habit_id' => ['required', 'integer', Rule::exists('habits', 'id')],
            'date' => ['required', 'date'],
        ]);

        $habitId = (int) $validated['habit_id'];
        $date = CarbonImmutable::parse((string) $validated['date'])->toDateString();

        // A student may only mark tasks for today — never a past or future day.
        abort_unless($date === CarbonImmutable::now()->toDateString(), 403);

        // A unique triple means an existing mark is simply removed on re-toggle.
        $existing = $child->habitMarks()
            ->where('habit_id', $habitId)
            ->whereDate('date', $date)
            ->first();

        if ($existing !== null) {
            $existing->delete();
        } else {
            $child->habitMarks()->create([
                'habit_id' => $habitId,
                'marked_by_id' => null,
                'date' => $date,
            ]);
        }

        return back();
    }
}
