import { Head, router } from '@inertiajs/react';
import {
    HabitTrackerBoard,
    type TrackerData,
} from '@/components/habit-tracker-board';

/**
 * Student habit tracker: the monthly grid where the student ticks off each
 * daily task for their class.
 */
export default function StudentTracker({
    student,
    tracker,
}: {
    student: { id: number; name: string };
    tracker: TrackerData;
}) {
    /** Mark or unmark a habit for a given day this month. */
    function toggleHabit(habitId: number, day: number) {
        const date = `${tracker.month}-${String(day).padStart(2, '0')}`;
        router.post(
            '/student/tracker/marks',
            { habit_id: habitId, date },
            { preserveScroll: true, preserveState: true },
        );
    }

    return (
        <>
            <Head title="My habits" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        My habits
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Tick off each task as you complete it, {student.name}.
                    </p>
                </div>

                <HabitTrackerBoard
                    tracker={tracker}
                    editableDay={tracker.editable_day ?? null}
                    onToggle={toggleHabit}
                />
            </div>
        </>
    );
}
