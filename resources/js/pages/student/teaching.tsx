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

                {/* Teaching content */}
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
                                    <a
                                        key={index}
                                        href={resource.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="flex items-center gap-2 text-sm hover:underline"
                                    >
                                        <Paperclip className="size-3.5 text-muted-foreground" />
                                        {resource.title}
                                    </a>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Assignments for this teaching */}
                {teaching.assignments.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Assignments
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="flex flex-col gap-2">
                            {teaching.assignments.map((assignment) => (
                                <div
                                    key={assignment.id}
                                    className="flex items-center justify-between gap-2 text-sm"
                                >
                                    <span className="flex items-center gap-2">
                                        <FileText className="size-3.5 text-muted-foreground" />
                                        {assignment.title}
                                    </span>
                                    <div className="flex items-center gap-2">
                                        {assignment.due_at && (
                                            <Badge variant="secondary">
                                                Due {assignment.due_at}
                                            </Badge>
                                        )}
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            asChild
                                        >
                                            <Link
                                                href={`/student/assessments/${assignment.id}`}
                                            >
                                                Open
                                            </Link>
                                        </Button>
                                    </div>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}

                {/* Personal notes */}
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
                        <form onSubmit={saveNote} className="flex flex-col gap-3">
                            <textarea
                                rows={5}
                                value={form.data.body}
                                onChange={(e) =>
                                    form.setData('body', e.target.value)
                                }
                                placeholder="Write what you learned..."
                                className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            />
                            {form.errors.body && (
                                <p className="text-sm text-destructive">
                                    {form.errors.body}
                                </p>
                            )}
                            <Button
                                type="submit"
                                size="sm"
                                className="self-start"
                                disabled={form.processing}
                            >
                                Save note
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
