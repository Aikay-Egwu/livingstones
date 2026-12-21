import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, FileText, NotebookPen, Paperclip, Video } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

/** A downloadable resource attached to a teaching. */
type Resource = { title: string; url: string };

/** An assignment (assessment) the student can complete. */
type Assignment = { id: number; title: string; due_at: string | null };

/** The teaching being read. */
type Teaching = {
    id: number;
    title: string;
    category: string;
    scripture: string | null;
    summary: string | null;
    body: string | null;
    video_url: string | null;
    resources: Resource[];
    published_at: string | null;
    assignments: Assignment[];
};

/**
 * Lets a student read a teaching, open its assignments, and write a personal
 * note that is saved against the teaching.
 */
export default function StudentTeaching({
    teaching,
    note,
}: {
    student: { id: number; name: string };
    teaching: Teaching;
    note: string;
}) {
    const form = useForm({ body: note });

    /** Save the student's personal note for this teaching. */
    function saveNote(event: React.FormEvent) {
        event.preventDefault();
        form.put(`/student/teachings/${teaching.id}/notes`, {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title={teaching.title} />

            <div className="flex flex-col gap-6">
                <TeachingHeader teaching={teaching} />

                {/* Teaching content */}
                <TeachingContentCard teaching={teaching} />

                {/* Assignments for this teaching */}
                {teaching.assignments.length > 0 && (
                    <AssignmentsCard assignments={teaching.assignments} />
                )}

                {/* Personal notes */}
                <NotesCard
                    value={form.data.body}
                    onChange={(value) => form.setData('body', value)}
                    error={form.errors.body}
                    processing={form.processing}
                    onSubmit={saveNote}
                />
            </div>
        </>
    );
}

/** Back link, title, and meta for the teaching being read. */
function TeachingHeader({ teaching }: { teaching: Teaching }) {
    return (
        <div>
            <Button variant="ghost" size="sm" asChild className="mb-2">
                <Link href="/student">
                    <ArrowLeft className="size-4" />
                    All teachings
                </Link>
            </Button>
            <h1 className="text-2xl font-semibold tracking-tight">
                {teaching.title}
            </h1>
            <p className="text-sm text-muted-foreground">
                {teaching.category}
                {teaching.scripture ? ` · ${teaching.scripture}` : ''}
                {teaching.published_at
                    ? ` · ${teaching.published_at}`
                    : ''}
            </p>
        </div>
    );
}

/** Lesson body with optional video and downloadable resources. */
function TeachingContentCard({ teaching }: { teaching: Teaching }) {
    return (
        <Card>
            <CardHeader>
                {teaching.summary && (
                    <CardDescription>{teaching.summary}</CardDescription>
                )}
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                {teaching.body ? (
                    <p className="text-sm leading-relaxed whitespace-pre-line">
                        {teaching.body}
                    </p>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        No lesson content has been added yet.
                    </p>
                )}

                {teaching.video_url && (
                    <Button
                        variant="outline"
                        size="sm"
                        className="self-start"
                        asChild
                    >
                        <a
                            href={teaching.video_url}
                            target="_blank"
                            rel="noreferrer"
                        >
                            <Video className="size-4" />
                            Watch video
                        </a>
                    </Button>
                )}

                {teaching.resources.length > 0 && (
                    <div className="flex flex-col gap-1">
                        {teaching.resources.map((resource, index) => (
                            <ResourceLink key={index} resource={resource} />
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

/** A single downloadable resource link. */
function ResourceLink({ resource }: { resource: Resource }) {
    return (
        <a
            href={resource.url}
            target="_blank"
            rel="noreferrer"
            className="flex items-center gap-2 text-sm hover:underline"
        >
            <Paperclip className="size-3.5 text-muted-foreground" />
            {resource.title}
        </a>
    );
}

/** Card listing the assignments attached to the teaching. */
function AssignmentsCard({ assignments }: { assignments: Assignment[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Assignments</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-2">
                {assignments.map((assignment) => (
                    <AssignmentItem
                        key={assignment.id}
                        assignment={assignment}
                    />
                ))}
            </CardContent>
        </Card>
    );
}

/** A single assignment row with its due date and open action. */
function AssignmentItem({ assignment }: { assignment: Assignment }) {
    return (
        <div className="flex items-center justify-between gap-2 text-sm">
            <span className="flex items-center gap-2">
                <FileText className="size-3.5 text-muted-foreground" />
                {assignment.title}
            </span>
            <div className="flex items-center gap-2">
                {assignment.due_at && (
                    <Badge variant="secondary">Due {assignment.due_at}</Badge>
                )}
                <Button size="sm" variant="outline" asChild>
                    <Link href={`/student/assessments/${assignment.id}`}>
                        Open
                    </Link>
                </Button>
            </div>
        </div>
    );
}

/** Personal note editor with save handling. */
function NotesCard({
    value,
    onChange,
    error,
    processing,
    onSubmit,
}: {
    value: string;
    onChange: (value: string) => void;
    error?: string;
    processing: boolean;
    onSubmit: (event: React.FormEvent) => void;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <NotebookPen className="size-4" />
                    My notes
                </CardTitle>
                <CardDescription>
                    Only you can see these notes.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={onSubmit} className="flex flex-col gap-3">
                    <textarea
                        rows={5}
                        value={value}
                        onChange={(e) => onChange(e.target.value)}
                        placeholder="Write what you learned..."
                        className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    />
                    {error && (
                        <p className="text-sm text-destructive">{error}</p>
                    )}
                    <Button
                        type="submit"
                        size="sm"
                        className="self-start"
                        disabled={processing}
                    >
                        Save note
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}
