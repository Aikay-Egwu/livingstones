import { Head, router, useForm } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, ImageIcon, Upload } from 'lucide-react';
import { useState } from 'react';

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
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

/** A child the parent can switch the tracker to. */
type ChildOption = { id: number; name: string };

/** A parent's uploaded monthly tracker photo. */
type Submission = {
    id: number;
    month: string;
    submitted_at: string | null;
    photo_url: string;
};

/**
 * Monthly accountability calendar where a parent marks each habit and uploads
 * the completed tracker photo for a child.
 */
export default function PortalTracker({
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
    const [uploadOpen, setUploadOpen] = useState(false);
    const form = useForm<{ month: string; photo: File | null }>({
        month: tracker?.month ?? '',
        photo: null,
    });

    /** Reload the tracker for a different child and/or month. */
    function visit(params: { child?: number; month?: string }) {
        router.get(
            '/portal/tracker',
            {
                child: params.child ?? selectedChildId ?? undefined,
                month: params.month ?? tracker?.month ?? undefined,
            },
            { preserveScroll: true },
        );
    }

    /** Toggle a single habit circle on the given day. */
    function toggle(habitId: number, day: number) {
        if (!tracker || !selectedChildId) {
            return;
        }

        const date = `${tracker.month}-${String(day).padStart(2, '0')}`;

        router.post(
            `/portal/tracker/${selectedChildId}/marks`,
            { habit_id: habitId, date },
            { preserveScroll: true, preserveState: true },
        );
    }

    /** Open the upload dialog primed with the current month. */
    function openUpload() {
        if (tracker) {
            form.setData('month', tracker.month);
        }

        setUploadOpen(true);
    }

    /** Upload the tracker photo for the selected month. */
    function submitUpload(event: React.FormEvent) {
        event.preventDefault();

        if (!selectedChildId) {
            return;
        }

        form.post(`/portal/tracker/${selectedChildId}/submissions`, {
            preserveScroll: true,
            onSuccess: () => {
                setUploadOpen(false);
                form.reset();
            },
        });
    }

    return (
        <>
            <Head title="Habit Tracker" />

            <div className="flex flex-col gap-6 p-4">
                <TrackerHeader tracker={tracker} onUpload={openUpload} />

                {children.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            Add a child first to start tracking habits.
                        </CardContent>
                    </Card>
                ) : (
                    <>
                        <TrackerControls
                            children={children}
                            selectedChildId={selectedChildId}
                            tracker={tracker}
                            onVisit={visit}
                        />

                        {tracker && (
                            <HabitTrackerBoard
                                tracker={tracker}
                                onToggle={toggle}
                            />
                        )}
                    </>
                )}

                {submissions.length > 0 && (
                    <SubmissionsCard submissions={submissions} />
                )}
            </div>

            {/* Tracker photo upload dialog */}
            <UploadDialog
                open={uploadOpen}
                onOpenChange={setUploadOpen}
                tracker={tracker}
                photoError={form.errors.photo}
                processing={form.processing}
                onPhotoChange={(photo) => form.setData('photo', photo)}
                onSubmit={submitUpload}
            />
        </>
    );
}

/** Page heading with the upload trigger shown once a tracker exists. */
function TrackerHeader({
    tracker,
    onUpload,
}: {
    tracker: TrackerData | null;
    onUpload: () => void;
}) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight">
                    Habit Tracker
                </h1>
                <p className="text-sm text-muted-foreground">
                    Mark each habit your child completes and upload
                    their monthly tracker.
                </p>
            </div>
            {tracker && (
                <Button onClick={onUpload}>
                    <Upload className="size-4" />
                    Upload tracker
                </Button>
            )}
        </div>
    );
}

/** Child selector and month navigation controls for the tracker. */
function TrackerControls({
    children,
    selectedChildId,
    tracker,
    onVisit,
}: {
    children: ChildOption[];
    selectedChildId: number | null;
    tracker: TrackerData | null;
    onVisit: (params: { child?: number; month?: string }) => void;
}) {
    return (
        <div className="flex flex-wrap items-center gap-3">
            <Select
                value={
                    selectedChildId
                        ? String(selectedChildId)
                        : undefined
                }
                onValueChange={(value) =>
                    onVisit({ child: Number(value) })
                }
            >
                <SelectTrigger className="w-56">
                    <SelectValue placeholder="Select a child" />
                </SelectTrigger>
                <SelectContent>
                    {children.map((child) => (
                        <SelectItem
                            key={child.id}
                            value={String(child.id)}
                        >
                            {child.name}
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
                            onVisit({ month: tracker.prev_month })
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
                            onVisit({ month: tracker.next_month })
                        }
                    >
                        <ChevronRight className="size-4" />
                    </Button>
                </div>
            )}
        </div>
    );
}

/** List of the parent's uploaded monthly tracker photos. */
function SubmissionsCard({ submissions }: { submissions: Submission[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">
                    Tracker photos
                </CardTitle>
                <CardDescription>
                    Your uploaded monthly tracker photos.
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-2">
                {submissions.map((submission) => (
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
                ))}
            </CardContent>
        </Card>
    );
}

/** Dialog form for uploading the monthly tracker photo. */
function UploadDialog({
    open,
    onOpenChange,
    tracker,
    photoError,
    processing,
    onPhotoChange,
    onSubmit,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    tracker: TrackerData | null;
    photoError: string | undefined;
    processing: boolean;
    onPhotoChange: (photo: File | null) => void;
    onSubmit: (event: React.FormEvent) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Upload tracker photo</DialogTitle>
                    <DialogDescription>
                        Attach a photo of the completed tracker for{' '}
                        {tracker?.month_label}.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={onSubmit} className="space-y-4">
                    <div className="grid gap-2">
                        <Label htmlFor="photo">
                            Photo (JPG, PNG or WebP, max 5 MB)
                        </Label>
                        <Input
                            id="photo"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(event) =>
                                onPhotoChange(
                                    event.target.files?.[0] ?? null,
                                )
                            }
                            required
                        />
                        {photoError && (
                            <p className="text-sm text-destructive">
                                {photoError}
                            </p>
                        )}
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={processing}>
                            Upload
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

PortalTracker.layout = {
    breadcrumbs: [{ title: 'Habit Tracker', href: '/portal/tracker' }],
};
