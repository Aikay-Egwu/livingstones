import { Head, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, ImageIcon } from 'lucide-react';

import {
    HabitTrackerBoard,
    type TrackerData,
} from '@/components/habit-tracker-board';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

/** A student and the parent account they belong to. */
type ChildOption = { id: number; name: string; parent: string | null };

/** A student's uploaded monthly tracker photo. */
type Submission = {
    id: number;
    month: string;
    submitted_at: string | null;
    photo_url: string;
};

/**
 * Read-only view of a student's habit tracker and monthly submission history
 * for staff and administrators.
 */
export default function AdminHabitTracker({
    children,
    selectedChildId,
    tracker,
    submissions,
}: {
    children: ChildOption[];
    selectedChildId: number | null;
    tracker: TrackerData | null;
    submissions: Submission[];
}) {
    /** Reload the tracker for a different student and/or month. */
    function visit(params: { child?: number; month?: string }) {
        router.get(
            '/admin/habit-tracker',
            {
                child: params.child ?? selectedChildId ?? undefined,
                month: params.month ?? tracker?.month ?? undefined,
            },
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Habit Tracker" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Habit Tracker
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Review each student&apos;s accountability calendar and
                        monthly tracker submissions.
                    </p>
                </div>

                {children.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            No students registered yet.
                        </CardContent>
                    </Card>
                ) : (
                    <>
                        <div className="flex flex-wrap items-center gap-3">
                            <Select
                                value={
                                    selectedChildId
                                        ? String(selectedChildId)
                                        : undefined
                                }
                                onValueChange={(value) =>
                                    visit({ child: Number(value) })
                                }
                            >
                                <SelectTrigger className="w-64">
                                    <SelectValue placeholder="Select a student" />
                                </SelectTrigger>
                                <SelectContent>
                                    {children.map((child) => (
                                        <SelectItem
                                            key={child.id}
                                            value={String(child.id)}
                                        >
                                            {child.name}
                                            {child.parent
                                                ? ` · ${child.parent}`
                                                : ''}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            {tracker && (
                                <div className="flex items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        aria-label="Previous month"
                                        onClick={() =>
                                            visit({ month: tracker.prev_month })
                                        }
                                    >
                                        <ChevronLeft className="size-4" />
                                    </Button>
                                    <span className="min-w-36 text-center text-sm font-medium">
                                        {tracker.month_label}
                                    </span>
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        aria-label="Next month"
                                        onClick={() =>
                                            visit({ month: tracker.next_month })
                                        }
                                    >
                                        <ChevronRight className="size-4" />
                                    </Button>
                                </div>
                            )}
                        </div>

                        {tracker && (
                            <HabitTrackerBoard tracker={tracker} readOnly />
                        )}
                    </>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Submission history
                        </CardTitle>
                        <CardDescription>
                            Monthly tracker photos uploaded by the parent.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-2">
                        {submissions.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No tracker photos uploaded yet.
                            </p>
                        ) : (
                            submissions.map((submission) => (
                                <div
                                    key={submission.id}
                                    className="flex items-center justify-between gap-2 rounded-md border p-3"
                                >
                                    <span className="flex items-center gap-2 text-sm">
                                        <ImageIcon className="size-4 text-muted-foreground" />
                                        {submission.month}
                                        {submission.submitted_at
                                            ? ` · ${submission.submitted_at}`
                                            : ''}
                                    </span>
                                    <Button variant="outline" size="sm" asChild>
                                        <a
                                            href={submission.photo_url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            View
                                        </a>
                                    </Button>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AdminHabitTracker.layout = {
    breadcrumbs: [{ title: 'Habit Tracker', href: '/admin/habit-tracker' }],
};
