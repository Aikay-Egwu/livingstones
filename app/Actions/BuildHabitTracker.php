<?php

namespace App\Actions;

use App\Models\Child;
use App\Models\Habit;
use App\Models\HabitMark;
use App\Support\HabitTrackerProgress;
use Carbon\CarbonImmutable;

/**
 * Assembles the habit grid, per-day marks, and progress for a child's month.
 * Shared by the member portal and the staff read-only view.
 */
class BuildHabitTracker
{
    /**
     * Resolve a "YYYY-MM" query value to the first day of that month, falling
     * back to the current month when it is missing or malformed.
     */
    public static function resolveMonth(?string $value): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1) {
            return CarbonImmutable::parse($value.'-01')->startOfMonth();
        }

        return CarbonImmutable::now()->startOfMonth();
    }

    /**
     * Build the tracker payload for a child in a given month.
     *
     * @return array{
     *     month: string,
     *     month_label: string,
     *     days: int,
     *     prev_month: string,
     *     next_month: string,
     *     habits: array<int, array{id: int, name: string, slug: string, description: string|null, marked: array<int, int>, percent: int}>,
     *     overall_percent: int,
     *     total_marks: int,
     * }
     */
    public function handle(Child $child, CarbonImmutable $month): array
    {
        // Only the habits assigned to the child's class form their daily task list.
        $habits = $child->habits()
            ->orderBy('habits.sort_order')
            ->orderBy('habits.id')
            ->get();
        $daysInMonth = $month->daysInMonth;

        $marks = HabitMark::query()
            ->where('child_id', $child->id)
            ->whereYear('date', $month->year)
            ->whereMonth('date', $month->month)
            ->get();

        $rows = $habits->map(function (Habit $habit) use ($marks, $daysInMonth): array {
            // Distinct days the habit was completed, so the calendar can highlight them.
            $days = $marks->where('habit_id', $habit->id)
                ->map(fn (HabitMark $mark): int => (int) $mark->date->day)
                ->unique()
                ->sort()
                ->values();

            return [
                'id' => $habit->id,
                'name' => $habit->name,
                'slug' => $habit->slug,
                'description' => $habit->description,
                'marked' => $days->all(),
                'percent' => HabitTrackerProgress::forHabit($days->count(), $daysInMonth),
            ];
        })->all();

        return [
            'month' => $month->format('Y-m'),
            'month_label' => $month->format('F Y'),
            'days' => $daysInMonth,
            'prev_month' => $month->subMonthNoOverflow()->format('Y-m'),
            'next_month' => $month->addMonthNoOverflow()->format('Y-m'),
            'habits' => $rows,
            'overall_percent' => HabitTrackerProgress::overall($marks->count(), $habits->count(), $daysInMonth),
            'total_marks' => $marks->count(),
        ];
    }
}
