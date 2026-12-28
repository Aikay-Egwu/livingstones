import { Head, Link, router, useForm } from '@inertiajs/react';
import { CreditCard, Receipt, Star, Trash2 } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

/** A single payment recorded for a child. */
type ChildPayment = {
    id: number;
    amount: string;
    currency: string;
    type: string;
    type_label: string;
    status: string;
    status_label: string;
    paid_at: string | null;
    billing_month_label: string | null;
    receipt_url: string | null;
};

/** A child with their payment history. */
type Child = {
    id: number;
    name: string;
    monthly_fee: string | null;
    payments: ChildPayment[];
};

/** A saved card belonging to the member. */
type PaymentMethod = {
    id: number;
    label: string;
    exp_month: number | null;
    exp_year: number | null;
    is_default: boolean;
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

/** Props supplied by the portal payments controller. */
type PageProps = {
    children: Child[];
    paymentMethods: PaymentMethod[];
    membership: MembershipSummary;
    configured: boolean;
};

/** Values captured by the child payment form. */
type PaymentForm = {
    child_id: number | '';
    type: 'one_time' | 'recurring';
    amount: string;
};

/** Inertia form controller returned by `useForm` for the child payment form. */
type PaymentFormController = ReturnType<typeof useForm<PaymentForm>>;

/**
 * Portal payments page: per-child payment history, starting a new payment
 * through Stripe Checkout, and managing saved cards.
 */
export default function PortalPayments({
    children,
    paymentMethods,
    membership,
    configured,
}: PageProps) {
    const form = useForm<PaymentForm>({
        child_id: children[0]?.id ?? '',
        type: 'one_time',
        amount: '',
    });

    /** Start a Stripe Checkout session for the chosen child. */
    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post('/portal/payments/checkout');
    }

    /** Start a Stripe Checkout session that saves a card without charging. */
    function addCard() {
        router.post('/portal/payments/cards');
    }

    return (
        <>
            <Head title="Payments" />

            <div className="flex flex-col gap-6 p-4">
                <PaymentsHeader />

                {/* Membership balance, based on the number of children */}
                <MembershipBalanceCard membership={membership} />

                {!configured && <PaymentsDisabledCard />}

                {/* Start a payment */}
                {configured && children.length > 0 && (
                    <MakePaymentCard
                        children={children}
                        form={form}
                        onSubmit={submit}
                    />
                )}

                {/* Saved cards */}
                <SavedCardsCard
                    methods={paymentMethods}
                    configured={configured}
                    onAddCard={addCard}
                />

                {/* Payment history per child */}
                {children.map((child) => (
                    <ChildPaymentsCard key={child.id} child={child} />
                ))}
            </div>
        </>
    );
}

/** Page heading and introductory copy for the payments portal. */
function PaymentsHeader() {
    return (
        <div>
            <h1 className="text-2xl font-semibold tracking-tight">Payments</h1>
            <p className="text-sm text-muted-foreground">
                Pay for your children&apos;s programmes and manage your saved
                cards.
            </p>
        </div>
    );
}

/** Membership balance summary derived from the number of children. */
function MembershipBalanceCard({
    membership,
}: {
    membership: MembershipSummary;
}) {
    return (
        <Card>
            <CardHeader>
                <CardDescription>Membership balance</CardDescription>
                <CardTitle className="text-3xl">
                    {membership.currency} {membership.outstanding}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <p className="text-sm text-muted-foreground">
                    {membership.children} child
                    {membership.children === 1 ? '' : 'ren'} ·{' '}
                    {membership.currency} {membership.total} monthly total.
                    {membership.settled
                        ? ' You are all paid up.'
                        : ` ${membership.currency} ${membership.paid} received so far.`}
                </p>
                <ul className="mt-2 space-y-1 text-sm text-muted-foreground">
                    {membership.fees.map((fee) => (
                        <li key={fee.name}>
                            {fee.name}
                            {fee.class ? ` · ${fee.class}` : ''}:{' '}
                            {membership.currency} {fee.amount}
                        </li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}

/** Notice shown when card payments have not been enabled for the portal. */
function PaymentsDisabledCard() {
    return (
        <Card>
            <CardContent className="pt-6">
                <p className="text-sm text-muted-foreground">
                    Card payments are not enabled yet. Please contact us and we
                    will help you arrange your contribution.
                </p>
            </CardContent>
        </Card>
    );
}

/** Form for starting a one-time or recurring Stripe Checkout payment. */
function MakePaymentCard({
    children,
    form,
    onSubmit,
}: {
    children: Child[];
    form: PaymentFormController;
    onSubmit: (event: React.FormEvent) => void;
}) {
    const selectedChild = children.find(
        (child) => child.id === form.data.child_id,
    );
    const fixedFee =
        form.data.type === 'recurring' ? selectedChild?.monthly_fee : null;

    function selectChild(value: string) {
        const child = children.find((item) => item.id === Number(value));
        form.setData({
            ...form.data,
            child_id: Number(value),
            amount:
                form.data.type === 'recurring'
                    ? (child?.monthly_fee ?? '')
                    : form.data.amount,
        });
    }

    function selectType(value: 'one_time' | 'recurring') {
        form.setData({
            ...form.data,
            type: value,
            amount:
                value === 'recurring' ? (selectedChild?.monthly_fee ?? '') : '',
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Make a payment</CardTitle>
                <CardDescription>
                    One-time contributions or a monthly commitment.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={onSubmit} className="grid gap-4 sm:max-w-lg">
                    <div className="grid gap-2">
                        <Label htmlFor="child_id">Child</Label>
                        <Select
                            value={String(form.data.child_id)}
                            onValueChange={selectChild}
                        >
                            <SelectTrigger id="child_id">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {children.map((child) => (
                                    <SelectItem
                                        key={child.id}
                                        value={String(child.id)}
                                    >
                                        {child.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {form.errors.child_id && (
                            <p className="text-sm text-destructive">
                                {form.errors.child_id}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="type">Type</Label>
                            <Select
                                value={form.data.type}
                                onValueChange={(value) =>
                                    selectType(
                                        value as 'one_time' | 'recurring',
                                    )
                                }
                            >
                                <SelectTrigger id="type">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="one_time">
                                        One-time
                                    </SelectItem>
                                    <SelectItem value="recurring">
                                        Monthly
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="amount">
                                Amount (
                                {form.data.type === 'recurring'
                                    ? 'per month'
                                    : 'total'}
                                )
                            </Label>
                            <Input
                                id="amount"
                                type="number"
                                min={
                                    fixedFee !== null && fixedFee !== undefined
                                        ? '0'
                                        : '1'
                                }
                                step="0.01"
                                value={fixedFee ?? form.data.amount}
                                onChange={(e) =>
                                    form.setData('amount', e.target.value)
                                }
                                readOnly={
                                    fixedFee !== null && fixedFee !== undefined
                                }
                                required
                            />
                            {form.errors.amount && (
                                <p className="text-sm text-destructive">
                                    {form.errors.amount}
                                </p>
                            )}
                        </div>
                    </div>

                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="w-fit"
                    >
                        <CreditCard className="size-4" />
                        Continue to payment
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

/** Saved Stripe cards with add-card, set-default, and remove actions. */
function SavedCardsCard({
    methods,
    configured,
    onAddCard,
}: {
    methods: PaymentMethod[];
    configured: boolean;
    onAddCard: () => void;
}) {
    return (
        <Card>
            <CardHeader className="flex-row items-center justify-between space-y-0">
                <div>
                    <CardTitle>Saved cards</CardTitle>
                    <CardDescription>
                        Cards are stored securely with Stripe.
                    </CardDescription>
                </div>
                {configured && (
                    <Button variant="outline" size="sm" onClick={onAddCard}>
                        <CreditCard className="size-4" />
                        Add card
                    </Button>
                )}
            </CardHeader>
            <CardContent className="space-y-3">
                {methods.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No saved cards yet.
                    </p>
                ) : (
                    methods.map((method) => (
                        <SavedCardRow key={method.id} method={method} />
                    ))
                )}
            </CardContent>
        </Card>
    );
}

/** A single saved card row with its default/remove actions. */
function SavedCardRow({ method }: { method: PaymentMethod }) {
    return (
        <div className="flex items-center justify-between gap-3 rounded-lg border p-3">
            <div className="flex items-center gap-3">
                <CreditCard className="size-4 text-muted-foreground" />
                <div>
                    <p className="font-medium">{method.label}</p>
                    <p className="text-xs text-muted-foreground">
                        Expires {String(method.exp_month).padStart(2, '0')}/
                        {method.exp_year}
                    </p>
                </div>
                {method.is_default && (
                    <Badge variant="secondary">Default</Badge>
                )}
            </div>
            <div className="flex items-center gap-2">
                {!method.is_default && (
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() =>
                            router.patch(
                                `/portal/payments/cards/${method.id}/default`,
                                {},
                                {
                                    preserveScroll: true,
                                },
                            )
                        }
                    >
                        <Star className="size-4" />
                        Set default
                    </Button>
                )}
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={() =>
                        router.delete(`/portal/payments/cards/${method.id}`, {
                            preserveScroll: true,
                        })
                    }
                >
                    <Trash2 className="size-4" />
                    Remove
                </Button>
            </div>
        </div>
    );
}

/** Payment history card for a single child. */
function ChildPaymentsCard({ child }: { child: Child }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{child.name}</CardTitle>
                <CardDescription>Payment history</CardDescription>
            </CardHeader>
            <CardContent className="overflow-x-auto">
                {child.payments.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No payments recorded yet.
                    </p>
                ) : (
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-muted-foreground">
                                <th className="py-2 pr-4 font-medium">Date</th>
                                <th className="py-2 pr-4 font-medium">For</th>
                                <th className="py-2 pr-4 font-medium">Type</th>
                                <th className="py-2 pr-4 font-medium">
                                    Amount
                                </th>
                                <th className="py-2 pr-4 font-medium">
                                    Status
                                </th>
                                <th className="py-2 font-medium">Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            {child.payments.map((payment) => (
                                <PaymentRow
                                    key={payment.id}
                                    payment={payment}
                                />
                            ))}
                        </tbody>
                    </table>
                )}
            </CardContent>
        </Card>
    );
}

/** A single payment history table row. */
function PaymentRow({ payment }: { payment: ChildPayment }) {
    return (
        <tr className="border-b last:border-0">
            <td className="py-3 pr-4">{payment.paid_at ?? '—'}</td>
            <td className="py-3 pr-4">{payment.billing_month_label ?? '—'}</td>
            <td className="py-3 pr-4">{payment.type_label}</td>
            <td className="py-3 pr-4">
                {payment.currency} {payment.amount}
            </td>
            <td className="py-3 pr-4">
                <Badge
                    variant={
                        payment.status === 'succeeded' ? 'default' : 'secondary'
                    }
                >
                    {payment.status_label}
                </Badge>
            </td>
            <td className="py-3">
                {payment.receipt_url ? (
                    <Link
                        href={payment.receipt_url}
                        className="inline-flex items-center gap-1 text-primary underline-offset-4 hover:underline"
                    >
                        <Receipt className="size-4" />
                        View
                    </Link>
                ) : (
                    '—'
                )}
            </td>
        </tr>
    );
}

PortalPayments.layout = {
    breadcrumbs: [{ title: 'Payments', href: '/portal/payments' }],
};
