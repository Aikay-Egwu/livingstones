<?php

namespace App\Support;

/**
 * Pure completion math for the student accountability tracker, kept free of
 * framework dependencies so it can be unit tested in isolation.
 */
final class HabitTrackerProgress
{
    /**
     * Percentage of the month's days a single habit was marked (0–100).
     */
    public static function forHabit(int $markedDays, int $daysInMonth): int
    {
        if ($daysInMonth <= 0 || $markedDays <= 0) {
            return 0;
        }

        return (int) round(min($markedDays, $daysInMonth) / $daysInMonth * 100);
    }

    /**
     * Overall completion across every habit for the month (0–100).
     */
    public static function overall(int $totalMarks, int $habitCount, int $daysInMonth): int
    {
        $capacity = $habitCount * $daysInMonth;

        if ($capacity <= 0 || $totalMarks <= 0) {
            return 0;
        }

        return (int) round(min($totalMarks, $capacity) / $capacity * 100);
    }
}
