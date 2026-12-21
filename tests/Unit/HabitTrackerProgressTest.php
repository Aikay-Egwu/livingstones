<?php

use App\Support\HabitTrackerProgress;

test('a habit marked every day of a month is fully complete', function () {
    expect(HabitTrackerProgress::forHabit(31, 31))->toBe(100);
});

test('an unmarked habit is zero percent', function () {
    expect(HabitTrackerProgress::forHabit(0, 31))->toBe(0);
});

test('half a month of marks rounds to fifty percent', function () {
    expect(HabitTrackerProgress::forHabit(15, 30))->toBe(50);
});

test('per-habit completion rounds to the nearest whole percent', function () {
    expect(HabitTrackerProgress::forHabit(1, 31))->toBe(3)
        ->and(HabitTrackerProgress::forHabit(2, 30))->toBe(7);
});

test('overall completion measures marks against every habit and day', function () {
    // 5 habits × 31 days = 155 possible marks.
    expect(HabitTrackerProgress::overall(155, 5, 31))->toBe(100)
        ->and(HabitTrackerProgress::overall(50, 5, 30))->toBe(33)
        ->and(HabitTrackerProgress::overall(0, 5, 31))->toBe(0);
});

test('progress is safe when there is nothing to divide by', function () {
    expect(HabitTrackerProgress::forHabit(5, 0))->toBe(0)
        ->and(HabitTrackerProgress::overall(100, 0, 31))->toBe(0);
});
