import { Head, router, usePage } from '@inertiajs/react';
import { Download, Save } from 'lucide-react';
import { useState } from 'react';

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

/** Report filters currently applied. */
type Filters = {
    from: string | null;
    to: string | null;
    class_id: number | null;
};

/** A class available for filtering. */
type ClassRoom = { id: number; name: string };

/** A grouped report row. */
type Row = {
    total: number;
    count: number;
    month?: string;
    class?: string;
    child?: string;
};

/** Props supplied by the admin payments controller. */
type PageProps = {
    filters: Filters;
    classes: ClassRoom[];
    fee: string;
    currency: string;
    summary: { total: number; count: number; currency: string };
    byMonth: Row[];
    byClass: Row[];
    byChild: Row[];
};

/** Format an amount stored in minor units as a currency string. */
function money(amount: number, currency: string): string {
    return `${currency} ${(amount / 100).toFixed(2)}`;
}

/** Administrator payment reporting with month, class, and child breakdowns. */
export default function AdminPayments() {
    const { filters, classes, fee, currency, summary, byMonth, byClass, byChild } =
        usePage<PageProps>().props;

    // Local state for the per-child fee editor; seeded from the current fee.
    const [feeValue, setFeeValue] = useState(fee);

    /** Save a new per-child membership fee. */
    function saveFee(event: React.FormEvent) {
        event.preventDefault();
        router.patch(
            '/admin/payments/fee',
            { fee: feeValue },
            { preserveScroll: true },
        );
    }

    /** Reload the report with the chosen filters. */
    function apply(next: Partial<Filters>) {
        const merged = { ...filters, ...next };
        // Drop empty filters so the URL only carries active ones.
        const params: Record<string, string | number> = {};
        if (merged.from) params.from = merged.from;
        if (merged.to) params.to = merged.to;
        if (merged.class_id) params.class_id = merged.class_id;

        router.get('/admin/payments', params, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    /** Build the CSV export URL for the current filters. */
    const exportUrl = `/admin/payments/export?${new URLSearchParams(
        Object.entries(filters).reduce<Record<string, string>>(
            (acc, [key, value]) => {
                if (value !== null && value !== '') {
                    acc[key] = String(value);
                }
                return acc;
            },
            {},
        ),
    ).toString()}`;

    return (
        <>
            <Head title="Payments" />

            <div className="flex flex-col gap-6 p-4">
                <PaymentsHeader exportUrl={exportUrl} />

                {/* Filters */}
                <PaymentFilters
                    filters={filters}
                    classes={classes}
                    onApply={apply}
                />

                {/* Per-child membership fee */}
                <FeeCard
                    currency={currency}
                    feeValue={feeValue}
                    onFeeChange={setFeeValue}
                    onSubmit={saveFee}
                />

                {/* Summary */}
                <SummaryCard summary={summary} />

                {/* Breakdowns */}
                <BreakdownsSection
                    byMonth={byMonth}
                    byClass={byClass}
                    byChild={byChild}
                    currency={summary.currency}
                />
            </div>
        </>
    );
}

/** Page header with the CSV export action for the current filters. */
function PaymentsHeader({ exportUrl }: { exportUrl: string }) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight">
                    Payments
                </h1>
                <p className="text-sm text-muted-foreground">
                    Settled contributions across classes and children.
                </p>
            </div>
            <Button asChild variant="outline">
                <a href={exportUrl}>
                    <Download className="size-4" />
                    Export CSV
                </a>
            </Button>
        </div>
    );
}

/** Date and class filter controls that reload the report. */
function PaymentFilters({
    filters,
    classes,
    onApply,
}: {
    filters: Filters;
    classes: ClassRoom[];
    onApply: (next: Partial<Filters>) => void;
}) {
    return (
        <Card>
            <CardContent className="grid gap-4 pt-6 sm:grid-cols-3">
                <div className="grid gap-2">
                    <Label htmlFor="from">From</Label>
                    <Input
                        id="from"
                        type="date"
                        value={filters.from ?? ''}
                        onChange={(e) =>
                            onApply({ from: e.target.value || null })
                        }
                    />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="to">To</Label>
                    <Input
                        id="to"
                        type="date"
                        value={filters.to ?? ''}
                        onChange={(e) =>
                            onApply({ to: e.target.value || null })
                        }
                    />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="class_id">Class</Label>
                    <select
                        id="class_id"
                        value={filters.class_id ?? ''}
                        onChange={(e) =>
                            onApply({
                                class_id: e.target.value
                                    ? Number(e.target.value)
                                    : null,
                            })
                        }
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        <option value="">All classes</option>
                        {classes.map((classRoom) => (
                            <option
                                key={classRoom.id}
                                value={classRoom.id}
                            >
                                {classRoom.name}
                            </option>
                        ))}
                    </select>
                </div>
            </CardContent>
        </Card>
    );
}

/** Per-child membership fee editor; the total is this fee times each child. */
function FeeCard({
    currency,
    feeValue,
    onFeeChange,
    onSubmit,
}: {
    currency: string;
    feeValue: string;
    onFeeChange: (value: string) => void;
    onSubmit: (event: React.FormEvent) => void;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Membership fee</CardTitle>
                <CardDescription>
                    What each family is charged per child. The total is
                    this amount multiplied by the number of children.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form
                    onSubmit={onSubmit}
                    className="flex flex-wrap items-end gap-3"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="fee">
                            Fee per child ({currency})
                        </Label>
                        <Input
                            id="fee"
                            type="number"
                            min="0"
                            step="0.01"
                            value={feeValue}
                            onChange={(e) =>
                                onFeeChange(e.target.value)
                            }
                            className="w-40"
                            required
                        />
                    </div>
                    <Button type="submit">
                        <Save className="size-4" />
                        Save fee
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

/** Total settled amount and the number of payments. */
function SummaryCard({
    summary,
}: {
    summary: { total: number; count: number; currency: string };
}) {
    return (
        <Card>
            <CardHeader>
                <CardDescription>Total settled</CardDescription>
                <CardTitle className="text-3xl">
                    {money(summary.total, summary.currency)}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <p className="text-sm text-muted-foreground">
                    {summary.count} payment
                    {summary.count === 1 ? '' : 's'}
                </p>
            </CardContent>
        </Card>
    );
}

/** Three grouped breakdown cards: by month, by class, and by child. */
function BreakdownsSection({
    byMonth,
    byClass,
    byChild,
    currency,
}: {
    byMonth: Row[];
    byClass: Row[];
    byChild: Row[];
    currency: string;
}) {
    return (
        <div className="grid gap-4 lg:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardTitle>By month</CardTitle>
                </CardHeader>
                <CardContent>
                    <BreakdownTable
                        heading="Month"
                        rows={byMonth}
                        currency={currency}
                        labelKey="month"
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>By class</CardTitle>
                </CardHeader>
                <CardContent>
                    <BreakdownTable
                        heading="Class"
                        rows={byClass}
                        currency={currency}
                        labelKey="class"
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>By child</CardTitle>
                </CardHeader>
                <CardContent>
                    <BreakdownTable
                        heading="Child"
                        rows={byChild}
                        currency={currency}
                        labelKey="child"
                    />
                </CardContent>
            </Card>
        </div>
    );
}

/** A compact grouped-total table used for each report breakdown. */
function BreakdownTable({
    heading,
    rows,
    currency,
    labelKey,
}: {
    heading: string;
    rows: Row[];
    currency: string;
    labelKey: 'month' | 'class' | 'child';
}) {
    if (rows.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No payments in this range.
            </p>
        );
    }

    return (
        <table className="w-full text-sm">
            <thead>
                <tr className="border-b text-left text-muted-foreground">
                    <th className="py-2 pr-4 font-medium">{heading}</th>
                    <th className="py-2 pr-4 font-medium">Count</th>
                    <th className="py-2 font-medium">Total</th>
                </tr>
            </thead>
            <tbody>
                {rows.map((row, index) => (
                    <tr key={index} className="border-b last:border-0">
                        <td className="py-2 pr-4">{row[labelKey] ?? '—'}</td>
                        <td className="py-2 pr-4">{row.count}</td>
                        <td className="py-2">{money(row.total, currency)}</td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

AdminPayments.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Payments', href: '/admin/payments' },
    ],
};
