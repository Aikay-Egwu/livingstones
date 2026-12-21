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
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Welcome back, {account.name.split(' ')[0]}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Here is a snapshot of your family&apos;s membership.
                    </p>
                </div>

                {/* At-a-glance stats */}
                <div className="grid gap-4 sm:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardDescription>Children registered</CardDescription>
                            <CardTitle className="text-3xl">
                                {children.length}
                            </CardTitle>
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

                    <Card>
                        <CardHeader>
                            <CardDescription>Growth records</CardDescription>
                            <CardTitle className="text-3xl">
                                {growthRecordCount}
                            </CardTitle>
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

                    {/* Membership contributions, based on the number of children */}
                    <Card className="sm:col-span-2">
                        <CardHeader>
                            <CardDescription>
                                Membership contributions
                            </CardDescription>
                            <CardTitle className="text-3xl">
                                {membership.currency} {membership.total}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <p className="text-sm text-muted-foreground">
                                {membership.children} × {membership.currency}{' '}
                                {membership.per_child} per child
                                {membership.settled
                                    ? ' · up to date'
                                    : ` · ${membership.currency} ${membership.outstanding} outstanding`}
                            </p>
                            <Button asChild variant="outline" size="sm">
                                <Link href="/portal/payments">
                                    <CreditCard className="size-4" />
                                    Go to payments
                                </Link>
                            </Button>
                        </CardContent>
                    </Card>
                </div>

                {/* Registered children list */}
                <Card>
                    <CardHeader>
                        <CardTitle>Your children</CardTitle>
                        <CardDescription>
                            Each child is registered separately under your
                            account.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {children.length === 0 ? (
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
                            children.map((child) => (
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
            </div>
        </>
    );
}

PortalDashboard.layout = {
    breadcrumbs: [{ title: 'My Family', href: '/portal' }],
};
