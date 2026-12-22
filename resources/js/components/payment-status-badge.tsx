import {
    CircleCheck,
    CircleDashed,
    CircleDollarSign,
    CircleX,
    Clock3,
    TriangleAlert,
    type LucideIcon,
} from 'lucide-react';

import { Badge } from '@/components/admin/badge';

/** States produced by the backend monthly payment calendar. */
export type MonthlyPaymentStatus =
    | 'paid'
    | 'unpaid'
    | 'expired'
    | 'pending'
    | 'failed'
    | 'refunded'
    | 'canceled'
    | 'upcoming'
    | 'before_enrolment';

type BadgeVariant = 'default' | 'secondary' | 'destructive' | 'outline';

const statusStyles: Record<
    MonthlyPaymentStatus,
    { variant: BadgeVariant; icon: LucideIcon }
> = {
    paid: { variant: 'default', icon: CircleCheck },
    unpaid: { variant: 'secondary', icon: CircleDollarSign },
    expired: { variant: 'destructive', icon: TriangleAlert },
    pending: { variant: 'secondary', icon: Clock3 },
    failed: { variant: 'destructive', icon: CircleX },
    refunded: { variant: 'outline', icon: CircleDashed },
    canceled: { variant: 'outline', icon: CircleDashed },
    upcoming: { variant: 'outline', icon: CircleDashed },
    before_enrolment: { variant: 'outline', icon: CircleDashed },
};

/**
 * Payment status chip with an icon so state never relies on colour alone.
 */
export function PaymentStatusBadge({
    status,
    label,
}: {
    status: MonthlyPaymentStatus;
    label: string;
}) {
    const { variant, icon: Icon } = statusStyles[status];

    return (
        <Badge variant={variant}>
            <Icon aria-hidden="true" />
            {label}
        </Badge>
    );
}
