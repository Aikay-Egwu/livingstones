import { Head, Link, router } from '@inertiajs/react';
import { BookOpen, Check, FileText } from 'lucide-react';
import { useState } from 'react';
import { SearchInput } from '@/components/search-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';

/** A daily habit task with its completion state for today. */
type Task = { id: number; name: string; done: boolean };

/** An assignment (assessment) attached to a teaching. */
type Assignment = {
    id: number;
    title: string;
    due_at: string | null;
    done: boolean;
};

/** A teaching delivered to the student's class. */
type Teaching = {
    id: number;
    slug: string;
    title: string;
    category: string;
    scripture: string | null;
    summary: string | null;
    published_at: string | null;
    assignments: Assignment[];
};

/**
 * Student landing page: today's habit tasks and the teachings for their class
 * with any assignments still to be done.
 */
export default function StudentDashboard({
    student,
    teachings,
    today,
}: {
    student: { id: number; name: string; class_name: string | null };
    teachings: Teaching[];
    today: { date: string; tasks: Task[] };
}) {
    const [search, setSearch] = useState('');

    // Filter the class teachings by title as the student types.
    const query = search.trim().toLowerCase();
    const visibleTeachings = teachings.filter((teaching) =>
        teaching.title.toLowerCase().includes(query),
    );

    /** Toggle one of today's habit tasks on or off. */
    function toggleTask(habitId: number) {
        router.post(
            '/student/tracker/marks',
            { habit_id: habitId, date: today.date },
            { preserveScroll: true, preserveState: true },
        );
    }

    return (
        <>
            <Head title="My teachings" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Hi {student.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {student.class_name
                            ? `Your class: ${student.class_name}`
                            : 'No class assigned yet'}
                    </p>
                </div>

                {/* Today's habit tasks */}
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Today&apos;s tasks
                        </CardTitle>
                        <CardDescription>
                            Tick off each habit as you finish it.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-2">
                        {today.tasks.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                No habits assigned to your class yet.
                            </p>
                        )}
                        {today.tasks.map((task) => (
                            <button
                                key={task.id}
                                type="button"
                                onClick={() => toggleTask(task.id)}
                                className="flex items-center gap-3 rounded-md border p-3 text-left text-sm transition-colors hover:bg-muted/50"
                            >
                                <span
                                    className={cn(
                                        'flex size-5 items-center justify-center rounded-full border',
                                        task.done
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-muted-foreground/30',
                                    )}
                                >
                                    {task.done && <Check className="size-3" />}
                                </span>
                                <span
                                    className={cn(
                                        task.done && 'text-muted-foreground line-through',
                                    )}
                                >
                                    {task.name}
                                </span>
                            </button>
                        ))}
                    </CardContent>
                </Card>

                {/* Teachings for the student's class */}
                <div className="flex flex-col gap-3">
                    <h2 className="text-lg font-semibold tracking-tight">
                        Teachings
                    </h2>

                    <SearchInput
                        value={search}
                        onChange={setSearch}
                        placeholder="Search teachings by title…"
                        className="max-w-md"
                    />

                    {visibleTeachings.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            {search
                                ? 'No teachings match your search.'
                                : 'No teachings have been assigned to your class yet.'}
                        </p>
                    )}
                    {visibleTeachings.map((teaching) => (
                        <Card key={teaching.id}>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <BookOpen className="size-4" />
                                    {teaching.title}
                                </CardTitle>
                                <CardDescription>
                                    {teaching.category}
                                    {teaching.scripture
                                        ? ` · ${teaching.scripture}`
                                        : ''}
                                    {teaching.published_at
                                        ? ` · ${teaching.published_at}`
                                        : ''}
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-3">
                                {teaching.summary && (
                                    <p className="text-sm text-muted-foreground">
                                        {teaching.summary}
                                    </p>
                                )}

                                {teaching.assignments.length > 0 && (
                                    <ul className="flex flex-col gap-1">
                                        {teaching.assignments.map(
                                            (assignment) => (
                                                <li
                                                    key={assignment.id}
                                                    className="flex items-center justify-between gap-2 text-sm"
                                                >
                                                    <Link
                                                        href={`/student/assessments/${assignment.id}`}
                                                        className="flex items-center gap-2 hover:underline"
                                                    >
                                                        <FileText className="size-3.5 text-muted-foreground" />
                                                        {assignment.title}
                                                    </Link>
                                                    <Badge
                                                        variant={
                                                            assignment.done
                                                                ? 'default'
                                                                : 'secondary'
                                                        }
                                                    >
                                                        {assignment.done
                                                            ? 'Submitted'
                                                            : assignment.due_at
                                                              ? `Due ${assignment.due_at}`
                                                              : 'To do'}
                                                    </Badge>
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                )}

                                <Button
                                    variant="outline"
                                    size="sm"
                                    className="self-start"
                                    asChild
                                >
                                    <Link
                                        href={`/student/teachings/${teaching.slug}`}
                                    >
                                        Read teaching
                                    </Link>
                                </Button>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </>
    );
}
