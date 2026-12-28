import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, CreditCard, Gauge, UserPlus, Users } from 'lucide-react';

import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

/** A single child registered under the parent's account. */
type ChildSummary = {
    id: number;
    first_name: string;
    last_name: string;
    age_group: string;
    date_of_birth: string | null;
};

/** Membership fee summary computed from the number of children. */
type MembershipSummary = {
    children: number;
    per_child: string;
    fees: { name: string; class: string | null; amount: string }[];
    total: string;
    paid: string;
    outstanding: string;
    currency: string;
    settled: boolean;
};

/** Props supplied by the member portal dashboard controller. */
type PageProps = {
    children: ChildSummary[];
    growthRecordCount: number;
    membership: MembershipSummary;
    account: {
        name: string;
        email: string;
        phone: string | null;
        whatsapp: string | null;
        location: string | null;
    };
};

/** Member portal landing page summarising the signed-in family's account. */
export default function PortalDashboard() {
    const { children, growthRecordCount, membership, account } =
        usePage<PageProps>().props;

    return (
        <>
            <Head title="My Family" />

            <div className="flex flex-col gap-6 p-4">
                {/* Greeting */}
                <DashboardGreeting name={account.name} />

                {/* At-a-glance stats */}
                <div className="grid gap-4 sm:grid-cols-2">
                    <ChildrenSummaryCard count={children.length} />

                    <GrowthRecordsCard count={growthRecordCount} />

                    {/* Membership contributions, based on the number of children */}
                    <MembershipContributionsCard membership={membership} />
                </div>

                {/* Registered children list */}
                <ChildrenListCard items={children} />
            </div>
        </>
    );
}

/** Page heading greeting the signed-in parent by first name. */
function DashboardGreeting({ name }: { name: string }) {
    return (
        <div>
            <h1 className="text-2xl font-semibold tracking-tight">
                Welcome back, {name.split(' ')[0]}
            </h1>
            <p className="text-sm text-muted-foreground">
                Here is a snapshot of your family&apos;s membership.
            </p>
        </div>
    );
}

/** Stat card for the number of registered children, with a manage link. */
function ChildrenSummaryCard({ count }: { count: number }) {
    return (
        <Card>
            <CardHeader>
                <CardDescription>Children registered</CardDescription>
                <CardTitle className="text-3xl">{count}</CardTitle>
            </CardHeader>
            <CardContent>
                <Button asChild variant="outline" size="sm">
                    <Link href="/portal/children">
                        <Users className="size-4" />
                        Manage children
                    </Link>
                </Button>
            </CardContent>
        </Card>
    );
}

/** Stat card for the growth record count, with a view link. */
function GrowthRecordsCard({ count }: { count: number }) {
    return (
        <Card>
            <CardHeader>
                <CardDescription>Growth records</CardDescription>
                <CardTitle className="text-3xl">{count}</CardTitle>
            </CardHeader>
            <CardContent>
                <Button asChild variant="outline" size="sm">
                    <Link href="/portal/growth">
                        <Gauge className="size-4" />
                        View growth
                    </Link>
                </Button>
            </CardContent>
        </Card>
    );
}

/** Summary card for the family's membership contributions and balance. */
function MembershipContributionsCard({
    membership,
}: {
    membership: MembershipSummary;
}) {
    return (
        <Card className="sm:col-span-2">
            <CardHeader>
                <CardDescription>Membership contributions</CardDescription>
                <CardTitle className="text-3xl">
                    {membership.currency} {membership.total}
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                <p className="text-sm text-muted-foreground">
                    Monthly fees for {membership.children} child
                    {membership.children === 1 ? '' : 'ren'}
                    {membership.settled
                        ? ' · up to date'
                        : ` · ${membership.currency} ${membership.outstanding} outstanding`}
                </p>
                <ul className="space-y-1 text-sm text-muted-foreground">
                    {membership.fees.map((fee) => (
                        <li key={fee.name}>
                            {fee.name}
                            {fee.class ? ` · ${fee.class}` : ''}:{' '}
                            {membership.currency} {fee.amount}
                        </li>
                    ))}
                </ul>
                <Button asChild variant="outline" size="sm">
                    <Link href="/portal/payments">
                        <CreditCard className="size-4" />
                        Go to payments
                    </Link>
                </Button>
            </CardContent>
        </Card>
    );
}

/** Lists the children registered under the account, with an empty state. */
function ChildrenListCard({ items }: { items: ChildSummary[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Your children</CardTitle>
                <CardDescription>
                    Each child is registered separately under your account.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-3">
                {items.length === 0 ? (
                    <div className="flex flex-col items-start gap-3 rounded-lg border border-dashed p-6">
                        <p className="text-sm text-muted-foreground">
                            You have not registered any children yet.
                        </p>
                        <Button asChild size="sm">
                            <Link href="/portal/children">
                                <UserPlus className="size-4" />
                                Register a child
                            </Link>
                        </Button>
                    </div>
                ) : (
                    items.map((child) => (
                        <div
                            key={child.id}
                            className="flex items-center justify-between rounded-lg border p-3"
                        >
                            <div>
                                <p className="font-medium">
                                    {child.first_name} {child.last_name}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Ages {child.age_group}
                                    {child.date_of_birth
                                        ? ` · Born ${child.date_of_birth}`
                                        : ''}
                                </p>
                            </div>
                            <Button asChild variant="ghost" size="sm">
                                <Link
                                    href="/portal/children"
                                    aria-label={`Manage ${child.first_name}`}
                                >
                                    <ArrowRight className="size-4" />
                                </Link>
                            </Button>
                        </div>
                    ))
                )}
            </CardContent>
        </Card>
    );
}

PortalDashboard.layout = {
    breadcrumbs: [{ title: 'My Family', href: '/portal' }],
};
