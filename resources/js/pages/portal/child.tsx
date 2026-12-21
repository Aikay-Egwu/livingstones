import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpen,
    ExternalLink,
    KeyRound,
    ListChecks,
} from 'lucide-react';
import { useState } from 'react';

import {
    HabitTrackerBoard,
    type TrackerData,
} from '@/components/habit-tracker-board';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** Summary of the student shown at the top of the page. */
type ChildSummary = {
    id: number;
    name: string;
    age_group: string;
    class_name: string | null;
    username: string | null;
    has_login: boolean;
};

/** An assignment (assessment) attached to a teaching, with its state. */
type Assignment = {
    id: number;
    title: string;
    due_at: string | null;
    status: string;
};

/** A teaching delivered to the child's class with its assignments. */
type TeachingSummary = {
    id: number;
    title: string;
    category: string;
    scripture: string | null;
    summary: string | null;
    published_at: string | null;
    assignments: Assignment[];
};

/**
 * Per-student page: shows a child's class teachings, the assignments under each
 * teaching, and their daily habit tracker. Parents also manage the child's login.
 */
export default function PortalChild({
    child,
    teachings,
    tracker,
}: {
    child: ChildSummary;
    teachings: TeachingSummary[];
    tracker: TrackerData;
}) {
    const [search, setSearch] = useState('');

    // Filter the child's class teachings by title as the parent types.
    const query = search.trim().toLowerCase();
    const visibleTeachings = teachings.filter((teaching) =>
        teaching.title.toLowerCase().includes(query),
    );

    const loginForm = useForm({
        username: child.username ?? '',
        password: '',
    });

    /** Save the child's username and password. */
    function saveLogin(event: React.FormEvent) {
        event.preventDefault();
        loginForm.put(`/portal/children/${child.id}/login`, {
            preserveScroll: true,
            onSuccess: () => loginForm.setData('password', ''),
        });
    }

    /** Toggle a habit circle on a given day for this child. */
    function toggleHabit(habitId: number, day: number) {
        const date = `${tracker.month}-${String(day).padStart(2, '0')}`;
        router.post(
            `/portal/tracker/${child.id}/marks`,
            { habit_id: habitId, date },
            { preserveScroll: true, preserveState: true },
        );
    }

    return (
        <>
            <Head title={child.name} />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <Button variant="ghost" size="sm" asChild className="mb-2">
                        <Link href="/portal/children">
                            <ArrowLeft className="size-4" />
                            All children
                        </Link>
                    </Button>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {child.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Ages {child.age_group}
                        {child.class_name ? ` · ${child.class_name}` : ''}
                    </p>
                </div>

                {/* Teachings for the child's class, with their assignments */}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <BookOpen className="size-4" />
                            Teachings
                        </CardTitle>
                        <CardDescription>
                            Lessons delivered to {child.name}&apos;s class and
                            the assignments under each one.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <SearchInput
                            value={search}
                            onChange={setSearch}
                            placeholder="Search teachings by title…"
                        />

                        {visibleTeachings.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                {search
                                    ? 'No teachings match your search.'
                                    : 'No teachings have been assigned to this class yet.'}
                            </p>
                        )}
                        {visibleTeachings.map((teaching) => (
                            <div
                                key={teaching.id}
                                className="rounded-md border p-3"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div className="font-medium">
                                            {teaching.title}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {teaching.category}
                                            {teaching.scripture
                                                ? ` · ${teaching.scripture}`
                                                : ''}
                                        </div>
                                    </div>
                                    {teaching.published_at && (
                                        <Badge variant="secondary">
                                            {teaching.published_at}
                                        </Badge>
                                    )}
                                </div>

                                {teaching.summary && (
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        {teaching.summary}
                                    </p>
                                )}

                                <div className="mt-3">
                                    <div className="mb-1 flex items-center gap-1 text-xs font-medium text-muted-foreground">
                                        <ListChecks className="size-3.5" />
                                        Assignments
                                    </div>
                                    {teaching.assignments.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            No assignments yet.
                                        </p>
                                    ) : (
                                        <ul className="space-y-1">
                                            {teaching.assignments.map(
                                                (assignment) => (
                                                    <li
                                                        key={assignment.id}
                                                        className="flex items-center justify-between gap-2 text-sm"
                                                    >
                                                        <span>
                                                            {assignment.title}
                                                            {assignment.due_at
                                                                ? ` · due ${assignment.due_at}`
                                                                : ''}
                                                        </span>
                                                        <Badge
                                                            variant={
                                                                assignment.status ===
                                                                'pending'
                                                                    ? 'secondary'
                                                                    : 'default'
                                                            }
                                                        >
                                                            {assignment.status}
                                                        </Badge>
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    )}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                {/* Daily habit tracker for the child */}
                <div>
                    <h2 className="mb-3 text-lg font-semibold tracking-tight">
                        Habit tracker
                    </h2>
                    <HabitTrackerBoard tracker={tracker} onToggle={toggleHabit} />
                </div>

                {/* Child login credentials */}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <KeyRound className="size-4" />
                            Student login
                        </CardTitle>
                        <CardDescription>
                            {child.has_login
                                ? `${child.name} can sign in with these details.`
                                : `Create a username and password so ${child.name} can sign in.`}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={saveLogin}
                            className="flex flex-col gap-4 sm:flex-row sm:items-end"
                        >
                            <div className="grid flex-1 gap-2">
                                <Label htmlFor="username">Username</Label>
                                <Input
                                    id="username"
                                    value={loginForm.data.username}
                                    onChange={(e) =>
                                        loginForm.setData(
                                            'username',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                {loginForm.errors.username && (
                                    <p className="text-sm text-destructive">
                                        {loginForm.errors.username}
                                    </p>
                                )}
                            </div>
                            <div className="grid flex-1 gap-2">
                                <Label htmlFor="password">Password</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    value={loginForm.data.password}
                                    onChange={(e) =>
                                        loginForm.setData(
                                            'password',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                {loginForm.errors.password && (
                                    <p className="text-sm text-destructive">
                                        {loginForm.errors.password}
                                    </p>
                                )}
                            </div>
                            <Button
                                type="submit"
                                disabled={loginForm.processing}
                            >
                                {child.has_login ? 'Update' : 'Create'}
                            </Button>
                        </form>

                        {/* Direct link to the student sign-in page once credentials exist */}
                        {child.has_login && (
                            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-dashed p-3">
                                <p className="text-sm text-muted-foreground">
                                    {child.name} can sign in at{' '}
                                    <span className="font-mono">
                                        /student/login
                                    </span>
                                </p>
                                <Button asChild variant="outline" size="sm">
                                    <a
                                        href="/student/login"
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        Open student login
                                        <ExternalLink className="size-3.5" />
                                    </a>
                                </Button>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PortalChild.layout = {
    breadcrumbs: [
        { title: 'My Children', href: '/portal/children' },
        { title: 'Student', href: '/portal/children' },
    ],
};
