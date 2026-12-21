import { Head, usePage } from '@inertiajs/react';

import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

/** A recent parent application summary shown on the dashboard. */
type Application = {
    id: number;
    name: string | null;
    email: string | null;
    status: string;
    created_at: string;
};

/** Props supplied by the admin dashboard controller. */
type PageProps = {
    stats: {
        members: number;
        children: number;
        pendingApplications: number;
        subscribers: number;
        teachings: number;
        events: number;
    };
    recentApplications: Application[];
};

/** Admin console landing page with headline metrics. */
export default function AdminDashboard() {
    const { stats, recentApplications } = usePage<PageProps>().props;

    const cards = [
        { label: 'Members', value: stats.members },
        { label: 'Children', value: stats.children },
        { label: 'Pending applications', value: stats.pendingApplications },
        { label: 'Newsletter subscribers', value: stats.subscribers },
        { label: 'Teachings', value: stats.teachings },
        { label: 'Events', value: stats.events },
    ];

    return (
        <>
            <Head title="Admin Overview" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Admin Overview
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        A snapshot of ministry activity across the platform.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {cards.map((card) => (
                        <Card key={card.label}>
                            <CardHeader>
                                <CardTitle className="text-3xl">
                                    {card.value}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="text-sm text-muted-foreground">
                                    {card.label}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Recent applications</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {recentApplications.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No applications yet.
                            </p>
                        ) : (
                            recentApplications.map((application) => (
                                <div
                                    key={application.id}
                                    className="flex items-center justify-between rounded-lg border p-3"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {application.name ??
                                                application.email ??
                                                'Unnamed parent'}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {application.email ?? '—'} ·{' '}
                                            {application.created_at}
                                        </p>
                                    </div>
                                    <span className="text-xs font-medium capitalize">
                                        {application.status}
                                    </span>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [{ title: 'Admin Overview', href: '/admin' }],
};
