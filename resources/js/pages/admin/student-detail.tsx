import { Head, Link, useForm } from '@inertiajs/react';
import {
    BookOpen,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    Mail,
    MessageCircle,
    Phone,
    Save,
    TriangleAlert,
} from 'lucide-react';

import {
    HabitTrackerBoard,
    type TrackerData,
} from '@/components/habit-tracker-board';
import { Badge } from '@/components/admin/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/admin/card';
import { AdminPageHeader } from '@/components/admin/page-header';
import {
    PaymentStatusBadge,
    type MonthlyPaymentStatus,
} from '@/components/payment-status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

/** Monthly payment state shown for the selected month. */
type Payment = {
    billing_month: string;
    month_label: string;
    status: MonthlyPaymentStatus;
    status_label: string;
    amount: string;
    amount_cents: number;
    currency: string;
    paid_at: string | null;
    source: string | null;
    source_label: string | null;
    recorded_by: string | null;
    note: string | null;
    reminder_sent_at: string | null;
    has_record: boolean;
    editable: boolean;
};

/** A published assessment assigned to the student's class. */
type Assignment = {
    id: number;
    title: string;
    teaching_title: string | null;
    due_at: string | null;
    status: string;
    status_label: string;
    submitted_at: string | null;
    score: number | null;
    total_points: number;
};

/** The student and their family/contact details. */
type Student = {
    id: number;
    name: string;
    first_name: string;
    last_name: string;
    date_of_birth: string | null;
    age_group: string;
    class_name: string | null;
    username: string | null;
    has_login: boolean;
    whatsapp: string | null;
    notes: string | null;
    parent: {
        id: number;
        name: string;
        email: string;
        phone: string | null;
        whatsapp: string | null;
    } | null;
    joined_at: string | null;
};

type MonthInfo = {
    value: string;
    label: string;
    prev_month: string;
    next_month: string;
};

type PaymentUpdateStatus = 'paid' | 'pending' | 'failed' | 'unpaid';

type PaymentFormFields = {
    billing_month: string;
    status: PaymentUpdateStatus;
    amount: string;
    paid_at: string;
    note: string;
};

/** Administrator view of one student's record, work, habits, and payments. */
export default function AdminStudentDetail({
    student,
    month,
    payment,
    paymentHistory,
    currency,
    today,
    assignments,
    tracker,
}: {
    student: Student;
    month: MonthInfo;
    payment: Payment;
    paymentHistory: Payment[];
    fee: string;
    currency: string;
    today: string;
    assignments: Assignment[];
    tracker: TrackerData;
}) {
    return (
        <>
            <Head title={student.name} />

            <div className="admin-page">
                <StudentHeader student={student} month={month} />

                <div className="grid gap-4 xl:grid-cols-3">
                    <StudentProfileCard student={student} />
                    <div className="xl:col-span-2">
                        <PaymentCard
                            student={student}
                            payment={payment}
                            paymentHistory={paymentHistory}
                            currency={currency}
                            today={today}
                        />
                    </div>
                </div>

                <AssignmentsCard
                    studentName={student.name}
                    assignments={assignments}
                />

                <section
                    aria-labelledby="student-habit-tracker"
                    className="flex flex-col gap-3"
                >
                    <div>
                        <h2
                            id="student-habit-tracker"
                            className="flex items-center gap-2 text-lg font-semibold tracking-tight"
                        >
                            <CalendarDays
                                className="size-4"
                                aria-hidden="true"
                            />
                            Habit tracker
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Read-only habit marks for {month.label}.
                        </p>
                    </div>
                    <HabitTrackerBoard tracker={tracker} readOnly />
                </section>
            </div>
        </>
    );
}

/** Back link, student identity, and selected-month navigation. */
function StudentHeader({
    student,
    month,
}: {
    student: Student;
    month: MonthInfo;
}) {
    return (
        <AdminPageHeader
            back={{
                href: `/admin/students?month=${month.value}`,
                label: 'All students',
            }}
            title={student.name}
            description={`Ages ${student.age_group}${student.class_name ? ` · ${student.class_name}` : ' · Unassigned class'}`}
            actions={
                <div
                    className="flex items-center gap-2"
                    aria-label="Selected month"
                >
                    <Button variant="outline" size="icon" asChild>
                        <Link
                            href={`/admin/students/${student.id}?month=${month.prev_month}`}
                            preserveScroll
                            aria-label="Previous month"
                        >
                            <ChevronLeft className="size-4" />
                        </Link>
                    </Button>
                    <span className="min-w-36 text-center text-sm font-medium">
                        {month.label}
                    </span>
                    <Button variant="outline" size="icon" asChild>
                        <Link
                            href={`/admin/students/${student.id}?month=${month.next_month}`}
                            preserveScroll
                            aria-label="Next month"
                        >
                            <ChevronRight className="size-4" />
                        </Link>
                    </Button>
                </div>
            }
        />
    );
}

/** Registration, class, login, and parent contact details. */
function StudentProfileCard({ student }: { student: Student }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Profile</CardTitle>
                <CardDescription>
                    Registration and family contact details.
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-5">
                <dl className="grid grid-cols-2 gap-x-4 gap-y-4 text-sm">
                    <ProfileField
                        label="Date of birth"
                        value={student.date_of_birth ?? 'Not recorded'}
                    />
                    <ProfileField label="Age group" value={student.age_group} />
                    <ProfileField
                        label="Class"
                        value={student.class_name ?? 'Unassigned'}
                    />
                    <ProfileField
                        label="Joined"
                        value={student.joined_at ?? 'Not recorded'}
                    />
                    <ProfileField
                        label="Student login"
                        value={student.username ?? 'Not created'}
                    />
                    <ProfileField
                        label="WhatsApp"
                        value={student.whatsapp ?? 'Not recorded'}
                    />
                    {student.notes && (
                        <div className="col-span-2">
                            <dt className="text-xs font-medium text-muted-foreground">
                                Notes
                            </dt>
                            <dd className="mt-1 whitespace-pre-wrap">
                                {student.notes}
                            </dd>
                        </div>
                    )}
                </dl>

                {student.parent && (
                    <div className="border-t pt-4">
                        <p className="text-xs font-medium text-muted-foreground">
                            Parent / guardian
                        </p>
                        <Link
                            href={`/admin/members/${student.parent.id}`}
                            className="mt-2 inline-block font-medium hover:underline"
                        >
                            {student.parent.name}
                        </Link>
                        <div className="mt-2 flex flex-col gap-1 text-sm text-muted-foreground">
                            <a
                                href={`mailto:${student.parent.email}`}
                                className="flex items-center gap-2 hover:text-foreground hover:underline"
                            >
                                <Mail className="size-3.5" aria-hidden="true" />
                                {student.parent.email}
                            </a>
                            {student.parent.phone && (
                                <a
                                    href={`tel:${student.parent.phone}`}
                                    className="flex items-center gap-2 hover:text-foreground hover:underline"
                                >
                                    <Phone
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {student.parent.phone}
                                </a>
                            )}
                            {student.parent.whatsapp && (
                                <span className="flex items-center gap-2">
                                    <MessageCircle
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {student.parent.whatsapp}
                                </span>
                            )}
                        </div>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

/** One label/value pair in the profile definition list. */
function ProfileField({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-xs font-medium text-muted-foreground">
                {label}
            </dt>
            <dd className="mt-1 break-words">{value}</dd>
        </div>
    );
}

/** Selected-month payment status, manual editor, and recent history. */
function PaymentCard({
    student,
    payment,
    paymentHistory,
    currency,
    today,
}: {
    student: Student;
    payment: Payment;
    paymentHistory: Payment[];
    currency: string;
    today: string;
}) {
    return (
        <Card className="h-full">
            <CardHeader className="flex-row items-start justify-between gap-3 space-y-0">
                <div>
                    <CardTitle>Monthly payment</CardTitle>
                    <CardDescription>
                        {student.name} · {payment.month_label}
                    </CardDescription>
                </div>
                <PaymentStatusBadge
                    status={payment.status}
                    label={payment.status_label}
                />
            </CardHeader>
            <CardContent className="flex flex-col gap-5">
                <PaymentNotice payment={payment} />

                {payment.has_record && <PaymentRecord payment={payment} />}

                {payment.editable ? (
                    <PaymentEditor
                        key={payment.billing_month}
                        studentId={student.id}
                        payment={payment}
                        currency={currency}
                        today={today}
                    />
                ) : (
                    <p className="rounded-md border bg-muted/30 p-3 text-sm text-muted-foreground">
                        This month is linked to a Stripe payment and cannot be
                        changed manually.
                    </p>
                )}

                <PaymentHistory
                    studentId={student.id}
                    payments={paymentHistory}
                    selectedMonth={payment.billing_month}
                />
            </CardContent>
        </Card>
    );
}

/** Explains what the selected calendar-derived state means. */
function PaymentNotice({ payment }: { payment: Payment }) {
    if (payment.status === 'expired') {
        return (
            <div className="flex gap-2 rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm">
                <TriangleAlert
                    className="mt-0.5 size-4 shrink-0 text-destructive"
                    aria-hidden="true"
                />
                <p>
                    This payment month has expired without a recorded payment.
                    {payment.reminder_sent_at
                        ? ` A reminder was sent on ${payment.reminder_sent_at}.`
                        : ' No expiry reminder has been sent for this month yet.'}
                </p>
            </div>
        );
    }

    const message = (() => {
        switch (payment.status) {
            case 'unpaid':
                return 'No payment has been recorded for this month yet.';
            case 'upcoming':
                return 'This month is in the future. You can still record a payment early.';
            case 'before_enrolment':
                return 'This month is before the student joined.';
            case 'pending':
                return payment.has_record
                    ? 'This payment is marked as pending and has not settled.'
                    : null;
            case 'failed':
                return 'The recorded payment for this month failed.';
            default:
                return null;
        }
    })();

    if (!message) {
        return null;
    }

    return <p className="text-sm text-muted-foreground">{message}</p>;
}

/** Read-only details of the payment record behind the status. */
function PaymentRecord({ payment }: { payment: Payment }) {
    return (
        <dl className="grid gap-4 rounded-lg border bg-muted/30 p-4 text-sm sm:grid-cols-3">
            <div>
                <dt className="text-xs text-muted-foreground">Amount</dt>
                <dd className="mt-1 font-medium">
                    {payment.currency} {payment.amount}
                </dd>
            </div>
            <div>
                <dt className="text-xs text-muted-foreground">Paid on</dt>
                <dd className="mt-1 font-medium">
                    {payment.paid_at ?? 'Not paid'}
                </dd>
            </div>
            <div>
                <dt className="text-xs text-muted-foreground">Source</dt>
                <dd className="mt-1">
                    {payment.source_label ?? 'Payment record'}
                </dd>
            </div>
            <div>
                <dt className="text-xs text-muted-foreground">Recorded by</dt>
                <dd className="mt-1">
                    {payment.recorded_by ?? 'Not recorded'}
                </dd>
            </div>
            <div>
                <dt className="text-xs text-muted-foreground">Reminder sent</dt>
                <dd className="mt-1">
                    {payment.reminder_sent_at ?? 'Not sent'}
                </dd>
            </div>
            {payment.note && (
                <div className="sm:col-span-3">
                    <dt className="text-xs text-muted-foreground">Note</dt>
                    <dd className="mt-1 whitespace-pre-wrap">{payment.note}</dd>
                </div>
            )}
        </dl>
    );
}

/** Manual payment form for changing the selected month's status and details. */
function PaymentEditor({
    studentId,
    payment,
    currency,
    today,
}: {
    studentId: number;
    payment: Payment;
    currency: string;
    today: string;
}) {
    const initialStatus: PaymentUpdateStatus =
        payment.status === 'paid' ||
        payment.status === 'pending' ||
        payment.status === 'failed'
            ? payment.status
            : 'paid';

    const form = useForm<PaymentFormFields>({
        billing_month: payment.billing_month,
        status: initialStatus,
        amount: payment.amount,
        paid_at: payment.paid_at ?? today,
        note: payment.note ?? '',
    });

    /** Save the manual update for this billing month. */
    function submit(event: React.FormEvent) {
        event.preventDefault();

        if (
            form.data.status === 'unpaid' &&
            payment.has_record &&
            !window.confirm(
                `Clear the recorded payment for ${payment.month_label}?`,
            )
        ) {
            return;
        }

        form.patch(`/admin/students/${studentId}/payment`, {
            preserveScroll: true,
            preserveState: true,
        });
    }

    return (
        <div className="border-t pt-5">
            <h3 className="font-medium">Update payment</h3>
            <p className="mt-1 text-sm text-muted-foreground">
                Record an offline or manual payment for this month.
            </p>

            <form onSubmit={submit} className="mt-4 grid gap-4 sm:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="payment_status">Status</Label>
                    <Select
                        value={form.data.status}
                        onValueChange={(value) =>
                            form.setData('status', value as PaymentUpdateStatus)
                        }
                    >
                        <SelectTrigger id="payment_status">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="paid">Paid</SelectItem>
                            <SelectItem value="pending">Pending</SelectItem>
                            <SelectItem value="failed">Failed</SelectItem>
                            <SelectItem value="unpaid">Unpaid</SelectItem>
                        </SelectContent>
                    </Select>
                    {form.errors.status && (
                        <p className="text-sm text-destructive">
                            {form.errors.status}
                        </p>
                    )}
                </div>

                {form.data.status !== 'unpaid' && (
                    <div className="grid gap-2">
                        <Label htmlFor="payment_amount">
                            Amount ({currency})
                        </Label>
                        <Input
                            id="payment_amount"
                            type="number"
                            min="0"
                            max="100000"
                            step="0.01"
                            value={form.data.amount}
                            onChange={(event) =>
                                form.setData('amount', event.target.value)
                            }
                            required
                        />
                        {form.errors.amount && (
                            <p className="text-sm text-destructive">
                                {form.errors.amount}
                            </p>
                        )}
                    </div>
                )}

                {form.data.status === 'paid' && (
                    <div className="grid gap-2">
                        <Label htmlFor="payment_paid_at">Paid on</Label>
                        <Input
                            id="payment_paid_at"
                            type="date"
                            value={form.data.paid_at}
                            onChange={(event) =>
                                form.setData('paid_at', event.target.value)
                            }
                            required
                        />
                        {form.errors.paid_at && (
                            <p className="text-sm text-destructive">
                                {form.errors.paid_at}
                            </p>
                        )}
                    </div>
                )}

                <div className="grid gap-2 sm:col-span-2">
                    <Label htmlFor="payment_note">Note (optional)</Label>
                    <Input
                        id="payment_note"
                        value={form.data.note}
                        onChange={(event) =>
                            form.setData('note', event.target.value)
                        }
                        placeholder="Bank transfer reference, receipt number, or other detail"
                        maxLength={500}
                    />
                    {form.errors.note && (
                        <p className="text-sm text-destructive">
                            {form.errors.note}
                        </p>
                    )}
                </div>

                {form.data.status === 'unpaid' && payment.has_record && (
                    <p className="text-sm text-muted-foreground sm:col-span-2">
                        Saving as unpaid will clear this manual payment record
                        for {payment.month_label}.
                    </p>
                )}

                <div className="sm:col-span-2">
                    <Button type="submit" disabled={form.processing}>
                        <Save className="size-4" />
                        Save payment
                    </Button>
                </div>
            </form>
        </div>
    );
}

/** Recent monthly payment states; each row re-opens that month. */
function PaymentHistory({
    studentId,
    payments,
    selectedMonth,
}: {
    studentId: number;
    payments: Payment[];
    selectedMonth: string;
}) {
    return (
        <div className="border-t pt-5">
            <h3 className="font-medium">Recent months</h3>
            <p className="mt-1 text-sm text-muted-foreground">
                Select a month to review or update its payment.
            </p>
            <div className="mt-3 overflow-x-auto">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b text-left text-muted-foreground">
                            <th className="py-2 pr-3 font-medium">Month</th>
                            <th className="py-2 pr-3 font-medium">Status</th>
                            <th className="py-2 pr-3 font-medium">Amount</th>
                            <th className="py-2 font-medium">Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        {payments.map((item) => (
                            <tr
                                key={item.billing_month}
                                className="border-b last:border-0"
                            >
                                <td className="py-2 pr-3">
                                    <Link
                                        href={`/admin/students/${studentId}?month=${item.billing_month}`}
                                        preserveScroll
                                        className={
                                            item.billing_month === selectedMonth
                                                ? 'font-medium underline underline-offset-4'
                                                : 'font-medium hover:underline'
                                        }
                                        aria-current={
                                            item.billing_month === selectedMonth
                                                ? 'true'
                                                : undefined
                                        }
                                    >
                                        {item.month_label}
                                    </Link>
                                </td>
                                <td className="py-2 pr-3">
                                    <PaymentStatusBadge
                                        status={item.status}
                                        label={item.status_label}
                                    />
                                </td>
                                <td className="py-2 pr-3 whitespace-nowrap">
                                    {item.currency} {item.amount}
                                </td>
                                <td className="py-2 whitespace-nowrap">
                                    {item.paid_at ?? '—'}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

/** Published assessments for the student's class and their completion state. */
function AssignmentsCard({
    studentName,
    assignments,
}: {
    studentName: string;
    assignments: Assignment[];
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <BookOpen className="size-4" aria-hidden="true" />
                    Assignments
                </CardTitle>
                <CardDescription>
                    Published assessments for {studentName}&apos;s class.
                </CardDescription>
            </CardHeader>
            <CardContent>
                {assignments.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Nothing has been assigned yet. Assignments appear when a
                        published assessment is attached to a teaching for this
                        student&apos;s class.
                    </p>
                ) : (
                    <div className="divide-y rounded-lg border">
                        {assignments.map((assignment) => (
                            <AssignmentRow
                                key={assignment.id}
                                assignment={assignment}
                            />
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

/** One assignment with its teaching, deadline, and result. */
function AssignmentRow({ assignment }: { assignment: Assignment }) {
    const variant =
        assignment.status === 'overdue'
            ? 'destructive'
            : assignment.status === 'pending'
              ? 'secondary'
              : assignment.status === 'graded' ||
                  assignment.status === 'submitted'
                ? 'default'
                : 'outline';

    return (
        <div className="flex flex-col gap-3 p-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p className="font-medium">{assignment.title}</p>
                <p className="mt-1 text-xs text-muted-foreground">
                    {assignment.teaching_title ?? 'No teaching'}
                    {assignment.due_at
                        ? ` · due ${assignment.due_at}`
                        : ' · no deadline'}
                </p>
            </div>
            <div className="flex flex-wrap items-center gap-3">
                {assignment.score !== null && (
                    <span className="text-sm text-muted-foreground">
                        {assignment.score} / {assignment.total_points} points
                    </span>
                )}
                {assignment.submitted_at && (
                    <span className="text-xs text-muted-foreground">
                        Submitted {assignment.submitted_at}
                    </span>
                )}
                <Badge variant={variant}>{assignment.status_label}</Badge>
            </div>
        </div>
    );
}

AdminStudentDetail.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Students', href: '/admin/students' },
    ],
};
