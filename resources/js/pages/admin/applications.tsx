import { Head, Link, router, usePage } from '@inertiajs/react';

import { Pagination } from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

/** A membership application awaiting or undergoing review. */
type Application = {
    id: number;
    child_full_name: string;
    age_group: string;
    location: string;
    submitted_by_name: string;
    submitter_relationship: string;
    email: string | null;
    parent_whatsapp: string;
    child_whatsapp: string;
    commitment: string;
    notes: string | null;
    status: string;
    created_at: string;
};

/** Props supplied by the admin application controller. */
type PageProps = {
    applications: Paginated<Application>;
    filters: { status: string };
};

const statuses = ['', 'pending', 'approved', 'rejected'] as const;

/** Review queue for membership applications. */
export default function AdminApplications() {
    const { applications, filters } = usePage<PageProps>().props;

    /** Persist a new status for the selected application. */
    function changeStatus(id: number, status: string) {
        router.patch(
            `/admin/applications/${id}`,
            { status },
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Applications" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Applications
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Review and process new membership applications.
                    </p>
                </div>

                {/* Status filter */}
                <div className="flex flex-wrap gap-2">
                    {statuses.map((status) => (
                        <Link
                            key={status || 'all'}
                            href={
                                status
                                    ? `/admin/applications?status=${status}`
                                    : '/admin/applications'
                            }
                            preserveScroll
                            className={cn(
                                'rounded-full border px-3 py-1 text-sm capitalize',
                                filters.status === status
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-background hover:bg-muted',
                            )}
                        >
                            {status || 'all'}
                        </Link>
                    ))}
                </div>

                <div className="space-y-4">
                    {applications.data.length === 0 ? (
                        <Card>
                            <CardContent className="py-10 text-center text-sm text-muted-foreground">
                                No applications to show.
                            </CardContent>
                        </Card>
                    ) : (
                        applications.data.map((application) => (
                            <Card key={application.id}>
                                <CardHeader className="flex-row items-start justify-between gap-4">
                                    <div>
                                        <CardTitle>
                                            {application.child_full_name}
                                        </CardTitle>
                                        <p className="text-xs text-muted-foreground">
                                            Ages {application.age_group} ·{' '}
                                            {application.created_at}
                                        </p>
                                    </div>
                                    <Badge
                                        variant={
                                            application.status === 'approved'
                                                ? 'default'
                                                : application.status ===
                                                    'rejected'
                                                  ? 'destructive'
                                                  : 'secondary'
                                        }
                                        className="capitalize"
                                    >
                                        {application.status}
                                    </Badge>
                                </CardHeader>
                                <CardContent className="space-y-4">
                                    <dl className="grid gap-2 text-sm sm:grid-cols-2">
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Submitted by
                                            </dt>
                                            <dd>
                                                {
                                                    application.submitted_by_name
                                                }{' '}
                                                (
                                                {
                                                    application.submitter_relationship
                                                }
                                                )
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Location
                                            </dt>
                                            <dd>{application.location}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Parent WhatsApp
                                            </dt>
                                            <dd>{application.parent_whatsapp}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Child WhatsApp
                                            </dt>
                                            <dd>{application.child_whatsapp}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Commitment
                                            </dt>
                                            <dd className="capitalize">
                                                {application.commitment}
                                            </dd>
                                        </div>
                                        {application.email && (
                                            <div>
                                                <dt className="text-muted-foreground">
                                                    Email
                                                </dt>
                                                <dd>{application.email}</dd>
                                            </div>
                                        )}
                                    </dl>

                                    {application.notes && (
                                        <p className="rounded-lg bg-muted p-3 text-sm">
                                            {application.notes}
                                        </p>
                                    )}

                                    <div className="flex items-center gap-3">
                                        <label
                                            htmlFor={`status-${application.id}`}
                                            className="text-sm text-muted-foreground"
                                        >
                                            Decision
                                        </label>
                                        <select
                                            id={`status-${application.id}`}
                                            value={application.status}
                                            onChange={(e) =>
                                                changeStatus(
                                                    application.id,
                                                    e.target.value,
                                                )
                                            }
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm capitalize shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                        >
                                            <option value="pending">
                                                Pending
                                            </option>
                                            <option value="approved">
                                                Approved
                                            </option>
                                            <option value="rejected">
                                                Rejected
                                            </option>
                                        </select>
                                    </div>
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>

                <Pagination paginator={applications} />
            </div>
        </>
    );
}

AdminApplications.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Applications', href: '/admin/applications' },
    ],
};
