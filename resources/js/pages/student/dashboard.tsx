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
                <DashboardHeader student={student} />

                {/* Today's habit tasks */}
                <TodayTasksCard tasks={today.tasks} onToggle={toggleTask} />

                {/* Teachings for the student's class */}
                <TeachingsSection
                    teachings={visibleTeachings}
                    search={search}
                    onSearchChange={setSearch}
                />
            </div>
        </>
    );
}

/** Greeting header showing the student's name and class. */
function DashboardHeader({
    student,
}: {
    student: { id: number; name: string; class_name: string | null };
}) {
    return (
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
    );
}

/** Card listing today's habit tasks with completion toggles. */
function TodayTasksCard({
    tasks,
    onToggle,
}: {
    tasks: Task[];
    onToggle: (id: number) => void;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Today&apos;s tasks</CardTitle>
                <CardDescription>
                    Tick off each habit as you finish it.
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-2">
                {tasks.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        No habits assigned to your class yet.
                    </p>
                )}
                {tasks.map((task) => (
                    <TodayTaskRow key={task.id} task={task} onToggle={onToggle} />
                ))}
            </CardContent>
        </Card>
    );
}

/** A single habit task row with its completion state. */
function TodayTaskRow({
    task,
    onToggle,
}: {
    task: Task;
    onToggle: (id: number) => void;
}) {
    return (
        <button
            type="button"
            onClick={() => onToggle(task.id)}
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
    );
}

/** Section listing the class teachings with a title filter. */
function TeachingsSection({
    teachings,
    search,
    onSearchChange,
}: {
    teachings: Teaching[];
    search: string;
    onSearchChange: (value: string) => void;
}) {
    return (
        <div className="flex flex-col gap-3">
            <h2 className="text-lg font-semibold tracking-tight">Teachings</h2>

            <SearchInput
                value={search}
                onChange={onSearchChange}
                placeholder="Search teachings by title…"
                className="max-w-md"
            />

            {teachings.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    {search
                        ? 'No teachings match your search.'
                        : 'No teachings have been assigned to your class yet.'}
                </p>
            )}
            {teachings.map((teaching) => (
                <TeachingCard key={teaching.id} teaching={teaching} />
            ))}
        </div>
    );
}

/** Card summarising a teaching, its assignments, and a read link. */
function TeachingCard({ teaching }: { teaching: Teaching }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <BookOpen className="size-4" />
                    {teaching.title}
                </CardTitle>
                <CardDescription>
                    {teaching.category}
                    {teaching.scripture ? ` · ${teaching.scripture}` : ''}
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
                        {teaching.assignments.map((assignment) => (
                            <AssignmentRow
                                key={assignment.id}
                                assignment={assignment}
                            />
                        ))}
                    </ul>
                )}

                <Button
                    variant="outline"
                    size="sm"
                    className="self-start"
                    asChild
                >
                    <Link href={`/student/teachings/${teaching.slug}`}>
                        Read teaching
                    </Link>
                </Button>
            </CardContent>
        </Card>
    );
}

/** A single assignment row with its submission status badge. */
function AssignmentRow({ assignment }: { assignment: Assignment }) {
    return (
        <li className="flex items-center justify-between gap-2 text-sm">
            <Link
                href={`/student/assessments/${assignment.id}`}
                className="flex items-center gap-2 hover:underline"
            >
                <FileText className="size-3.5 text-muted-foreground" />
                {assignment.title}
            </Link>
            <Badge
                variant={assignment.done ? 'default' : 'secondary'}
            >
                {assignment.done
                    ? 'Submitted'
                    : assignment.due_at
                      ? `Due ${assignment.due_at}`
                      : 'To do'}
            </Badge>
        </li>
    );
}
