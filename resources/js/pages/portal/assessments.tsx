import { Head, Link } from '@inertiajs/react';
import { ClipboardCheck, Clock } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

/** A child of the signed-in parent. */
type Child = { id: number; name: string; class_name: string | null };

/** A published assessment a child can complete. */
type Assessment = {
    id: number;
    title: string;
    teaching_title: string | null;
    due_at: string | null;
    question_count: number;
};

/** Map of "childId:assessmentId" to the submission status. */
type Submissions = Record<string, string>;

/**
 * Lists each child with the assessments they can complete, flagging any that
 * have already been submitted.
 */
export default function PortalAssessments({
    children,
    assessments,
    submissions,
}: {
    children: Child[];
    assessments: Assessment[];
    submissions: Submissions;
}) {
    return (
        <>
            <Head title="Assessments" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Assessments
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Complete the assessments assigned to each of your
                        children.
                    </p>
                </div>

                {children.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            Add a child to your account before completing
                            assessments.
                        </CardContent>
                    </Card>
                ) : assessments.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            There are no assessments available right now.
                        </CardContent>
                    </Card>
                ) : (
                    children.map((child) => (
                        <Card key={child.id}>
                            <CardHeader>
                                <CardTitle>{child.name}</CardTitle>
                                <CardDescription>
                                    {child.class_name ?? 'No class assigned'}
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-3">
                                {assessments.map((assessment) => {
                                    const status =
                                        submissions[
                                            `${child.id}:${assessment.id}`
                                        ];

                                    return (
                                        <div
                                            key={assessment.id}
                                            className="flex flex-wrap items-center justify-between gap-3 rounded-md border p-3"
                                        >
                                            <div className="min-w-0">
                                                <p className="font-medium">
                                                    {assessment.title}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {assessment.question_count}{' '}
                                                    question
                                                    {assessment.question_count ===
                                                    1
                                                        ? ''
                                                        : 's'}
                                                    {assessment.teaching_title
                                                        ? ` · ${assessment.teaching_title}`
                                                        : ''}
                                                </p>
                                                {assessment.due_at && (
                                                    <p className="mt-1 flex items-center gap-1 text-xs text-muted-foreground">
                                                        <Clock className="size-3" />
                                                        Due {assessment.due_at}
                                                    </p>
                                                )}
                                            </div>

                                            {status ? (
                                                <Badge variant="secondary">
                                                    {status === 'graded'
                                                        ? 'Graded'
                                                        : 'Submitted'}
                                                </Badge>
                                            ) : (
                                                <Button asChild size="sm">
                                                    <Link
                                                        href={`/portal/assessments/${assessment.id}/children/${child.id}`}
                                                    >
                                                        <ClipboardCheck className="size-4" />
                                                        Start
                                                    </Link>
                                                </Button>
                                            )}
                                        </div>
                                    );
                                })}
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>
        </>
    );
}

PortalAssessments.layout = {
    breadcrumbs: [{ title: 'Assessments', href: '/portal/assessments' }],
};
