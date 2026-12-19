import { Head, useForm } from '@inertiajs/react';
import { BadgeCheck, CreditCard } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

/** Commitment frequencies offered by the ministry. */
type Commitment = 'monthly' | 'quarterly' | 'yearly';

/** Props supplied by the membership controller. */
type PageProps = {
    commitments: { value: Commitment; label: string }[];
    subscription: {
        type: string;
        status: string;
        ends_at: string | null;
    } | null;
    configured: boolean;
};

/**
 * Membership page: shows the member's current subscription and lets them
 * start a new one through Stripe Checkout.
 */
export default function PortalMembership({
    commitments,
    subscription,
    configured,
}: PageProps) {
    const form = useForm<{ commitment: Commitment }>({
        commitment: commitments[0]?.value ?? 'monthly',
    });

    /** Send the member to Stripe Checkout for their chosen commitment. */
    const startCheckout = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/portal/membership/checkout');
    };

    return (
        <>
            <Head title="Membership" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Membership
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Manage your family&apos;s giving commitment.
                    </p>
                </div>

                {/* Current membership status */}
                <Card>
                    <CardHeader>
                        <CardDescription>Current membership</CardDescription>
                        <CardTitle className="flex items-center gap-2">
                            {subscription ? (
                                <>
                                    <BadgeCheck className="size-5 text-primary" />
                                    {subscription.type} commitment
                                </>
                            ) : (
                                'No active membership'
                            )}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {subscription ? (
                            <div className="flex items-center gap-2 text-sm">
                                <Badge
                                    variant={
                                        subscription.status === 'active'
                                            ? 'default'
                                            : 'secondary'
                                    }
                                >
                                    {subscription.status}
                                </Badge>
                                {subscription.ends_at && (
                                    <span className="text-muted-foreground">
                                        Ends {subscription.ends_at}
                                    </span>
                                )}
                            </div>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Choose a commitment below to set up your
                                membership.
                            </p>
                        )}
                    </CardContent>
                </Card>

                {/* Start a subscription */}
                <Card>
                    <CardHeader>
                        <CardDescription>Set up or change</CardDescription>
                        <CardTitle>Choose a commitment</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {configured ? (
                            <form
                                onSubmit={startCheckout}
                                className="flex flex-col gap-4 sm:max-w-sm"
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="commitment">
                                        Commitment frequency
                                    </Label>
                                    <Select
                                        value={form.data.commitment}
                                        onValueChange={(value) =>
                                            form.setData(
                                                'commitment',
                                                value as Commitment,
                                            )
                                        }
                                    >
                                        <SelectTrigger id="commitment">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {commitments.map((item) => (
                                                <SelectItem
                                                    key={item.value}
                                                    value={item.value}
                                                >
                                                    {item.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>

                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    <CreditCard className="size-4" />
                                    Continue to payment
                                </Button>
                            </form>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Card payments are not enabled yet. Please
                                contact us and we will help you set up your
                                commitment.
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PortalMembership.layout = {
    breadcrumbs: [{ title: 'Membership', href: '/portal/membership' }],
};
