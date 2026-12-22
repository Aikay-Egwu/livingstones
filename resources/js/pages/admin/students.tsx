import { Head, Link, router, usePage } from '@inertiajs/react';
import { ChevronRight, GraduationCap, Search, Wallet } from 'lucide-react';
import { useState } from 'react';

import { Pagination } from '@/components/admin/pagination';
import { AdminEmptyState } from '@/components/admin/empty-state';
import { AdminPageHeader } from '@/components/admin/page-header';
import {
    PaymentStatusBadge,
    type MonthlyPaymentStatus,
} from '@/components/payment-status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/admin/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated } from '@/types';

/** The selected month's payment summary for a student row. */
type PaymentSummary = {
    billing_month: string;
    status: MonthlyPaymentStatus;
    status_label: string;
    amount: string;
    currency: string;
    paid_at: string | null;
};

/** A student row in the directory. */
type StudentRow = {
    id: number;
    name: string;
    age_group: string;
    class_name: string | null;
    parent: string | null;
    parent_email: string | null;
    payment: PaymentSummary;
};

/** A class available for filtering the directory. */
type ClassRoom = { id: number; name: string };

/** Applied directory filters. */
type Filters = {
    search: string;
    class_id: number | null;
    month: string;
};

type PageProps = {
    students: Paginated<StudentRow>;
    filters: Filters;
    monthLabel: string;
    classes: ClassRoom[];
};

/** Searchable list of every student with their monthly payment state. */
export default function AdminStudents() {
    const { students, filters, monthLabel, classes } =
        usePage<PageProps>().props;

    const [search, setSearch] = useState(filters.search);
    const [classId, setClassId] = useState(
        filters.class_id ? String(filters.class_id) : '',
    );
    const [month, setMonth] = useState(filters.month);

    /** Reload the directory with all the chosen filters. */
    function applyFilters(event: React.FormEvent) {
        event.preventDefault();

        const params: Record<string, string | number> = { month };
        if (search.trim()) params.search = search.trim();
        if (classId) params.class_id = classId;

        router.get('/admin/students', params, { preserveScroll: true });
    }

    /** Return to the unfiltered current-month directory. */
    function resetFilters() {
        setSearch('');
        setClassId('');
        setMonth('');
        router.get('/admin/students', {}, { preserveScroll: true });
    }

    const hasFilters = Boolean(
        search || classId || filters.search || filters.class_id,
    );

    return (
        <>
            <Head title="Students" />

            <div className="admin-page">
                <AdminPageHeader
                    title="Students"
                    description="Open a student to review their assignments, habits, and monthly payments."
                    actions={
                        <Button asChild variant="outline">
                            <Link href="/admin/payments">
                                <Wallet className="size-4" />
                                Payments report
                            </Link>
                        </Button>
                    }
                />

                <Card>
                    <CardContent className="pt-6">
                        <form
                            onSubmit={applyFilters}
                            className="grid gap-4 md:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1fr)_auto] md:items-end"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="student_search">Search</Label>
                                <Input
                                    id="student_search"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Student, parent, email, or username"
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="student_class">Class</Label>
                                <select
                                    id="student_class"
                                    value={classId}
                                    onChange={(event) =>
                                        setClassId(event.target.value)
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

                            <div className="grid gap-2">
                                <Label htmlFor="student_payment_month">
                                    Payment month
                                </Label>
                                <Input
                                    id="student_payment_month"
                                    type="month"
                                    value={month}
                                    onChange={(event) =>
                                        setMonth(event.target.value)
                                    }
                                />
                            </div>

                            <div className="flex flex-wrap gap-2">
                                <Button type="submit">
                                    <Search className="size-4" />
                                    Apply
                                </Button>
                                {hasFilters && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={resetFilters}
                                    >
                                        Reset
                                    </Button>
                                )}
                            </div>
                        </form>
                        <p className="mt-3 text-xs text-muted-foreground">
                            Payment status shown for {monthLabel}.
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{students.total} students</CardTitle>
                        <CardDescription>
                            Select a student to see their full record and update
                            a monthly payment.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        {students.data.length === 0 ? (
                            <EmptyStudents onReset={resetFilters} />
                        ) : (
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-muted-foreground">
                                        <th className="py-2 pr-4 font-medium">
                                            Student
                                        </th>
                                        <th className="hidden py-2 pr-4 font-medium md:table-cell">
                                            Class
                                        </th>
                                        <th className="hidden py-2 pr-4 font-medium md:table-cell">
                                            Parent
                                        </th>
                                        <th className="py-2 pr-4 font-medium">
                                            Payment
                                        </th>
                                        <th className="py-2 font-medium">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {students.data.map((student) => (
                                        <StudentTableRow
                                            key={student.id}
                                            student={student}
                                            month={filters.month}
                                        />
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </CardContent>
                </Card>

                <Pagination paginator={students} />
            </div>
        </>
    );
}

/** One student row, linking through to their detail page. */
function StudentTableRow({
    student,
    month,
}: {
    student: StudentRow;
    month: string;
}) {
    const studentUrl = `/admin/students/${student.id}?month=${month}`;

    return (
        <tr className="border-b last:border-0">
            <td className="py-3 pr-4">
                <Link href={studentUrl} className="font-medium hover:underline">
                    {student.name}
                </Link>
                <div className="text-xs text-muted-foreground">
                    Ages {student.age_group}
                </div>
            </td>
            <td className="hidden py-3 pr-4 md:table-cell">
                {student.class_name ?? 'Unassigned'}
            </td>
            <td className="hidden py-3 pr-4 md:table-cell">
                {student.parent ?? '—'}
                {student.parent_email && (
                    <div className="text-xs text-muted-foreground">
                        {student.parent_email}
                    </div>
                )}
            </td>
            <td className="py-3 pr-4">
                <PaymentStatusBadge
                    status={student.payment.status}
                    label={student.payment.status_label}
                />
                <div className="mt-1 text-xs text-muted-foreground">
                    {student.payment.currency} {student.payment.amount}
                    {student.payment.paid_at
                        ? ` · paid ${student.payment.paid_at}`
                        : ''}
                </div>
            </td>
            <td className="py-3 text-right">
                <Button asChild variant="outline" size="sm">
                    <Link href={studentUrl} aria-label={`View ${student.name}`}>
                        View
                        <ChevronRight className="size-3.5" />
                    </Link>
                </Button>
            </td>
        </tr>
    );
}

/** Helpful empty state with a way back to the full directory. */
function EmptyStudents({ onReset }: { onReset: () => void }) {
    return (
        <AdminEmptyState
            icon={GraduationCap}
            title="No students found"
            description="Try another search, class, or payment month, or clear the filters to see the full directory."
            action={
                <Button type="button" variant="outline" onClick={onReset}>
                    Clear filters
                </Button>
            }
        />
    );
}

AdminStudents.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Students', href: '/admin/students' },
    ],
};
