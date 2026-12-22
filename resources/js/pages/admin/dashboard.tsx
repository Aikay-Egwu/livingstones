import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowUpRight,
    BookOpen,
    CalendarDays,
    ClipboardList,
    GraduationCap,
    Mail,
    Users,
} from 'lucide-react';
import type { ComponentType } from 'react';

import { Badge } from '@/components/admin/badge';
import { Card, CardHeader, CardTitle } from '@/components/admin/card';
import { AdminPageHeader } from '@/components/admin/page-header';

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

type GlanceItem = {
    label: string;
    value: number;
    href: string;
    icon: ComponentType<{ className?: string }>;
};

/** Status accents for application chips; colour is always paired with text. */
const applicationTone: Record<string, string> = {
    pending: 'border-transparent bg-gold-soft text-gold-strong',
    approved: 'border-transparent bg-navy-soft text-navy',
    rejected: 'border-transparent bg-destructive/10 text-destructive',
};

/** Turn a status slug into a readable label. */
function titleCase(value: string) {
    return value.charAt(0).toUpperCase() + value.slice(1);
}

/** Admin console landing page with headline metrics and recent applications. */
export default function AdminDashboard() {
    const { stats, recentApplications } = usePage<PageProps>().props;

    const glance: GlanceItem[] = [
        {
            label: 'Members',
            value: stats.members,
            href: '/admin/members',
            icon: Users,
        },
        {
            label: 'Children',
            value: stats.children,
            href: '/admin/students',
            icon: GraduationCap,
        },
        {
            label: 'Pending applications',
            value: stats.pendingApplications,
            href: '/admin/applications?status=pending',
            icon: ClipboardList,
        },
        {
            label: 'Newsletter subscribers',
            value: stats.subscribers,
            href: '/admin/newsletter',
            icon: Mail,
        },
        {
            label: 'Teachings',
            value: stats.teachings,
            href: '/admin/teachings',
            icon: BookOpen,
        },
        {
            label: 'Events',
            value: stats.events,
            href: '/admin/events',
            icon: CalendarDays,
        },
    ];

    const shortcuts = [
        {
            label: 'Review applications',
            hint: 'Enrolment queue',
            href: '/admin/applications',
            icon: ClipboardList,
        },
        {
            label: 'Member directory',
            hint: 'Families and staff',
            href: '/admin/members',
            icon: Users,
        },
        {
            label: 'Teachings library',
            hint: 'Publish the week',
            href: '/admin/teachings',
            icon: BookOpen,
        },
        {
            label: 'Newsletter',
            hint: 'Subscribers and campaigns',
            href: '/admin/newsletter',
            icon: Mail,
        },
    ];

    return (
        <>
            <Head title="Admin Overview" />

            <div className="admin-page">
                <AdminPageHeader
                    title="Admin Overview"
                    description="A snapshot of ministry activity across the platform."
                />

                <section aria-labelledby="ministry-at-a-glance">
                    <h2
                        id="ministry-at-a-glance"
                        className="mb-3 font-display text-2xl text-navy"
                    >
                        Ministry at a glance
                    </h2>

                    <div className="grid grid-cols-2 gap-px overflow-hidden rounded-xl border bg-border shadow-[0_1px_3px_0_rgba(0,0,0,0.10),0_1px_2px_-1px_rgba(0,0,0,0.10)] xl:grid-cols-3">
                        {glance.map((item) => {
                            const Icon = item.icon;
                            const isAttention =
                                item.label === 'Pending applications' &&
                                item.value > 0;

                            return (
                                <Link
                                    key={item.label}
                                    href={item.href}
                                    className="group relative flex items-center gap-3 bg-card p-4 transition-colors outline-none hover:bg-cloud focus-visible:bg-cloud focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset sm:p-5"
                                >
                                    <span
                                        aria-hidden="true"
                                        className={
                                            isAttention
                                                ? 'flex size-10 shrink-0 items-center justify-center rounded-full bg-gold-soft text-gold-strong'
                                                : 'flex size-10 shrink-0 items-center justify-center rounded-full bg-navy-soft text-navy'
                                        }
                                    >
                                        <Icon className="size-5" />
                                    </span>

                                    <span className="flex min-w-0 flex-col">
                                        <span className="font-mono text-[10px] leading-4 tracking-[0.13em] text-slate-ink uppercase">
                                            {item.label}
                                        </span>
                                        <span className="mt-0.5 text-[1.9rem] leading-none font-semibold">
                                            {item.value}
                                        </span>
                                    </span>

                                    <ArrowUpRight
                                        aria-hidden="true"
                                        className="ml-auto hidden size-4 shrink-0 text-slate-ink/40 transition-transform duration-150 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 sm:block"
                                    />
                                </Link>
                            );
                        })}
                    </div>
                </section>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)]">
                    <Card>
                        <CardHeader>
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <CardTitle>Recent applications</CardTitle>
                                <Link
                                    href="/admin/applications"
                                    className="inline-flex items-center gap-1 rounded text-sm text-navy underline-offset-4 hover:text-navy-dark hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                                >
                                    View all
                                    <ArrowUpRight className="size-4" />
                                </Link>
                            </div>
                        </CardHeader>

                        <div className="px-5">
                            {recentApplications.length === 0 ? (
                                <div className="flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-border bg-cloud/60 px-4 py-9 text-center">
                                    <span className="flex size-11 items-center justify-center rounded-full bg-navy-soft text-navy">
                                        <ClipboardList className="size-5" />
                                    </span>
                                    <p className="font-display text-xl text-navy">
                                        No applications yet
                                    </p>
                                    <p className="max-w-xs text-sm text-slate-ink">
                                        New membership applications will appear
                                        here for review.
                                    </p>
                                </div>
                            ) : (
                                <ul className="-mx-2 divide-y divide-border">
                                    {recentApplications.map((application) => (
                                        <li
                                            key={application.id}
                                            className="flex flex-wrap items-center gap-3 px-2 py-3"
                                        >
                                            <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-navy-soft font-display text-lg text-navy">
                                                {(
                                                    application.name ??
                                                    application.email ??
                                                    'A'
                                                )
                                                    .charAt(0)
                                                    .toUpperCase()}
                                            </div>

                                            <div className="min-w-0 flex-1">
                                                <p className="font-medium">
                                                    {application.name ??
                                                        application.email ??
                                                        'Unnamed parent'}
                                                </p>
                                                <p className="truncate text-xs text-slate-ink">
                                                    {application.email ?? '—'} ·{' '}
                                                    {application.created_at}
                                                </p>
                                            </div>

                                            <Badge
                                                className={
                                                    applicationTone[
                                                        application.status
                                                    ] ?? ''
                                                }
                                            >
                                                {titleCase(application.status)}
                                            </Badge>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Shortcuts</CardTitle>
                        </CardHeader>

                        <nav aria-label="Admin shortcuts" className="px-3">
                            <ul className="flex flex-col">
                                {shortcuts.map((shortcut) => {
                                    const Icon = shortcut.icon;

                                    return (
                                        <li key={shortcut.href}>
                                            <Link
                                                href={shortcut.href}
                                                className="group flex items-center gap-3 rounded-lg px-2 py-2.5 transition-colors outline-none hover:bg-cloud focus-visible:ring-2 focus-visible:ring-ring"
                                            >
                                                <span
                                                    aria-hidden="true"
                                                    className="flex size-8 shrink-0 items-center justify-center rounded-full bg-cloud text-navy group-hover:bg-navy-soft"
                                                >
                                                    <Icon className="size-4" />
                                                </span>
                                                <span className="min-w-0 flex-1">
                                                    <span className="block text-sm font-medium">
                                                        {shortcut.label}
                                                    </span>
                                                    <span className="block text-xs text-slate-ink">
                                                        {shortcut.hint}
                                                    </span>
                                                </span>
                                                <ArrowUpRight
                                                    aria-hidden="true"
                                                    className="size-4 shrink-0 text-slate-ink/50 transition-transform duration-150 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                                />
                                            </Link>
                                        </li>
                                    );
                                })}
                            </ul>
                        </nav>
                    </Card>
                </div>
            </div>
        </>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [{ title: 'Admin Overview', href: '/admin' }],
};
