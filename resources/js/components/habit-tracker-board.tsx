import { Check } from 'lucide-react';

import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';

/** A single habit row with the days of the month it was completed. */
export type TrackerHabit = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    marked: number[];
    percent: number;
};

/** The full tracker payload for one child and month. */
export type TrackerData = {
    child_name: string;
    month: string;
    month_label: string;
    days: number;
    prev_month: string;
    next_month: string;
    habits: TrackerHabit[];
    overall_percent: number;
    total_marks: number;
    /** The only day that can be toggled (students mark today only); null if none. */
    editable_day?: number | null;
};

/**
 * Interactive habit grid: habit rows × day columns of clickable circles, plus
 * per-habit and overall completion bars. Renders read-only for staff viewers.
 */
export function HabitTrackerBoard({
    tracker,
    readOnly = false,
    editableDay,
    onToggle,
}: {
    tracker: TrackerData;
    readOnly?: boolean;
    /** When set, only this day-of-month is clickable (students mark today only). */
    editableDay?: number | null;
    onToggle?: (habitId: number, day: number) => void;
}) {
    const days = Array.from({ length: tracker.days }, (_, index) => index + 1);
    // When a day is supplied, every other day is locked to the student.
    const restrictToDay = editableDay !== undefined;

    return (
        <div className="flex flex-col gap-4">
            <Card>
                <CardHeader>
                    <CardTitle>{tracker.month_label}</CardTitle>
                    <CardDescription>
                        {tracker.child_name} · {tracker.total_marks} mark
                        {tracker.total_marks === 1 ? '' : 's'} recorded
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {/* Horizontal scroll keeps the 31 columns usable on small screens. */}
                    <div className="overflow-x-auto">
                        <table className="border-separate border-spacing-0.5">
                            <thead>
                                <tr>
                                    <th className="sticky left-0 z-10 bg-card pr-3 text-left text-xs font-medium text-muted-foreground">
                                        Habit
                                    </th>
                                    {days.map((day) => (
                                        <th
                                            key={day}
                                            scope="col"
                                            className="w-6 text-center text-[10px] font-normal text-muted-foreground"
                                        >
                                            {day}
                                        </th>
                                    ))}
                                    <th className="pl-3 text-xs font-medium text-muted-foreground">
                                        Done
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {tracker.habits.map((habit) => (
                                    <tr key={habit.id}>
                                        <th
                                            scope="row"
                                            className="sticky left-0 z-10 min-w-44 bg-card pr-3 text-left text-sm font-medium"
                                        >
                                            {habit.name}
                                        </th>
                                        {days.map((day) => {
                                            const marked =
                                                habit.marked.includes(day);
                                            // Students may only tick today's column.
                                            const dayLocked =
                                                restrictToDay &&
                                                day !== editableDay;
                                            const disabled =
                                                readOnly || dayLocked;

                                            return (
                                                <td
                                                    key={day}
                                                    className="p-0 text-center"
                                                >
                                                    <button
                                                        type="button"
                                                        disabled={disabled}
                                                        aria-pressed={marked}
                                                        aria-label={`${habit.name} on day ${day}`}
                                                        onClick={() =>
                                                            onToggle?.(
                                                                habit.id,
                                                                day,
                                                            )
                                                        }
                                                        className={cn(
                                                            'mx-auto flex size-5 items-center justify-center rounded-full border transition-colors',
                                                            marked
                                                                ? 'border-primary bg-primary text-primary-foreground'
                                                                : 'border-muted-foreground/30 hover:border-primary',
                                                            disabled &&
                                                                'cursor-default',
                                                            dayLocked && 'opacity-40',
                                                        )}
                                                    >
                                                        {marked && (
                                                            <Check
                                                                className="size-3"
                                                                aria-hidden="true"
                                                            />
                                                        )}
                                                    </button>
                                                </td>
                                            );
                                        })}
                                        <td className="pl-3 text-right text-sm text-muted-foreground">
                                            {habit.percent}%
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">Progress</CardTitle>
                    <CardDescription>
                        Completion across every habit this month.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="space-y-1">
                        <div className="flex items-center justify-between text-sm">
                            <span className="text-muted-foreground">
                                Overall
                            </span>
                            <span className="font-medium">
                                {tracker.overall_percent}%
                            </span>
                        </div>
                        <ProgressBar
                            value={tracker.overall_percent}
                            label="Overall completion"
                        />
                    </div>
                    {tracker.habits.map((habit) => (
                        <div key={habit.id} className="space-y-1">
                            <div className="flex items-center justify-between text-sm">
                                <span className="text-muted-foreground">
                                    {habit.name}
                                </span>
                                <span className="font-medium">
                                    {habit.percent}%
                                </span>
                            </div>
                            <ProgressBar
                                value={habit.percent}
                                label={`${habit.name} completion`}
                            />
                        </div>
                    ))}
                </CardContent>
            </Card>
        </div>
    );
}

/** Accessible completion bar used for the overall and per-habit metrics. */
function ProgressBar({ value, label }: { value: number; label: string }) {
    return (
        <div
            className="h-2 w-full overflow-hidden rounded-full bg-muted"
            role="progressbar"
            aria-valuenow={value}
            aria-valuemin={0}
            aria-valuemax={100}
            aria-label={label}
        >
            <div
                className="h-full rounded-full bg-primary"
                style={{ width: `${value}%` }}
            />
        </div>
    );
}
