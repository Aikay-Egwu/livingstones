import { Head, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, ImageIcon } from 'lucide-react';

import {
    HabitTrackerBoard,
    type TrackerData,
} from '@/components/habit-tracker-board';
import { AdminEmptyState } from '@/components/admin/empty-state';
import { AdminPageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/admin/card';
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

            <div className="admin-page">
                <PageHeader />

                {children.length === 0 ? (
                    <NoStudentsCard />
                ) : (
                    <>
                        <div className="flex flex-wrap items-center gap-3">
                            <ChildSelector
                                children={children}
                                selectedChildId={selectedChildId}
                                onSelect={(childId) =>
                                    visit({ child: childId })
                                }
                            />

                            {tracker && (
                                <MonthNavigator
                                    tracker={tracker}
                                    onChange={(month) => visit({ month })}
                                />
                            )}
                        </div>

                        {tracker && (
                            <HabitTrackerBoard tracker={tracker} readOnly />
                        )}
                    </>
                )}

                <SubmissionHistory submissions={submissions} />
            </div>
        </>
    );
}

/** Title and description at the top of the habit tracker admin screen. */
function PageHeader() {
    return (
        <AdminPageHeader
            title="Habit Tracker"
            description="Review each student's accountability calendar and monthly tracker submissions."
        />
    );
}

/** Empty-state card shown when no students have registered yet. */
function NoStudentsCard() {
    return (
        <AdminEmptyState
            title="No students registered yet"
            description="Tracker calendars and monthly submissions will appear here once children are enrolled."
        />
    );
}

/** Student picker that reloads the tracker for the chosen child. */
function ChildSelector({
    children,
    selectedChildId,
    onSelect,
}: {
    children: ChildOption[];
    selectedChildId: number | null;
    onSelect: (childId: number) => void;
}) {
    return (
        <Select
            value={selectedChildId ? String(selectedChildId) : undefined}
            onValueChange={(value) => onSelect(Number(value))}
        >
            <SelectTrigger className="w-64">
                <SelectValue placeholder="Select a student" />
            </SelectTrigger>
            <SelectContent>
                {children.map((child) => (
                    <SelectItem key={child.id} value={String(child.id)}>
                        {child.name}
                        {child.parent ? ` · ${child.parent}` : ''}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

/** Previous/next month controls showing the currently selected month. */
function MonthNavigator({
    tracker,
    onChange,
}: {
    tracker: TrackerData;
    onChange: (month: string) => void;
}) {
    return (
        <div className="flex items-center gap-2">
            <Button
                variant="outline"
                size="icon"
                aria-label="Previous month"
                onClick={() => onChange(tracker.prev_month)}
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
                onClick={() => onChange(tracker.next_month)}
            >
                <ChevronRight className="size-4" />
            </Button>
        </div>
    );
}

/** Card listing the monthly tracker photos uploaded by parents. */
function SubmissionHistory({ submissions }: { submissions: Submission[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Submission history</CardTitle>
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
    );
}

AdminHabitTracker.layout = {
    breadcrumbs: [{ title: 'Habit Tracker', href: '/admin/habit-tracker' }],
};
