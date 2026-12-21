import { Head, router } from '@inertiajs/react';
import { Check, X } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

/** A proposed class move awaiting review or already decided. */
type Proposal = {
    id: number;
    child_name: string | null;
    parent_name: string | null;
    from_class_name: string | null;
    to_class_id: number | null;
    to_class_name: string | null;
    status: string;
    reason: string | null;
    created_at: string | null;
    reviewed_at: string | null;
};

/** Friendly labels and badge variants for proposal statuses. */
const STATUS: Record<
    string,
    { label: string; variant: 'default' | 'secondary' | 'destructive' }
> = {
    pending: { label: 'Pending', variant: 'secondary' },
    approved: { label: 'Approved', variant: 'default' },
    rejected: { label: 'Rejected', variant: 'destructive' },
};

/**
 * Staff review queue: approve or reject proposed class moves for aged-out children.
 */
export default function AdminTransitions({
    proposals,
    history,
}: {
    proposals: Proposal[];
    history: Proposal[];
}) {
    /** Send an approve or reject decision and keep the page in place. */
    function decide(id: number, decision: 'approve' | 'reject') {
        router.post(
            `/admin/transitions/${id}/${decision}`,
            {},
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Transitions" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Class transitions
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Children who have outgrown their class and the moves
                        awaiting your review.
                    </p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            {proposals.length} awaiting review
                        </CardTitle>
                        <CardDescription>
                            Approving a proposal moves the child and notifies
                            their parent.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-left text-muted-foreground">
                                    <th className="py-2 pr-4 font-medium">
                                        Child
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Parent
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        From
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        To
                                    </th>
                                    <th className="py-2 font-medium">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {proposals.map((proposal) => (
                                    <tr
                                        key={proposal.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="py-3 pr-4 font-medium">
                                            {proposal.child_name ?? '—'}
                                        </td>
                                        <td className="py-3 pr-4">
                                            {proposal.parent_name ?? '—'}
                                        </td>
                                        <td className="py-3 pr-4">
                                            {proposal.from_class_name ?? '—'}
                                        </td>
                                        <td className="py-3 pr-4">
                                            {proposal.to_class_name ?? '—'}
                                        </td>
                                        <td className="py-3 text-right">
                                            <div className="flex justify-end gap-2">
                                                <Button
                                                    size="sm"
                                                    onClick={() =>
                                                        decide(
                                                            proposal.id,
                                                            'approve',
                                                        )
                                                    }
                                                >
                                                    <Check className="size-4" />
                                                    Approve
                                                </Button>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        decide(
                                                            proposal.id,
                                                            'reject',
                                                        )
                                                    }
                                                >
                                                    <X className="size-4" />
                                                    Reject
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {proposals.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="py-6 text-center text-muted-foreground"
                                        >
                                            No transitions awaiting review.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>

                <div className="space-y-4">
                    <h2 className="text-lg font-medium">Recent decisions</h2>
                    <Card>
                        <CardContent className="p-0">
                            {history.length === 0 ? (
                                <p className="p-4 text-sm text-muted-foreground">
                                    No decisions recorded yet.
                                </p>
                            ) : (
                                <ul className="divide-y">
                                    {history.map((proposal) => (
                                        <li
                                            key={proposal.id}
                                            className="flex items-center justify-between gap-3 p-3 text-sm"
                                        >
                                            <span className="font-medium">
                                                {proposal.child_name ?? '—'}
                                                <span className="font-normal text-muted-foreground">
                                                    {' '}
                                                    ·{' '}
                                                    {proposal.from_class_name ??
                                                        '—'}{' '}
                                                    →{' '}
                                                    {proposal.to_class_name ??
                                                        '—'}
                                                </span>
                                            </span>
                                            <Badge
                                                variant={
                                                    STATUS[proposal.status]
                                                        ?.variant ?? 'secondary'
                                                }
                                            >
                                                {STATUS[proposal.status]
                                                    ?.label ?? proposal.status}
                                            </Badge>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

AdminTransitions.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Transitions', href: '/admin/transitions' },
    ],
};
