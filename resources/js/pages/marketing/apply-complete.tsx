import { Head, Link, usePage } from '@inertiajs/react';
import { BadgeCheck, CircleAlert, MailCheck } from 'lucide-react';

import { EnrolmentSteps } from '@/components/marketing/enrolment-steps';
import { PageHero } from '@/components/marketing/page-hero';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { send as resendVerification } from '@/routes/verification';

/** Membership fee summary supplied by the enrolment controller. */
type Summary = {
    children: number;
    per_child: string;
    fees: { name: string; class: string | null; amount: string }[];
    total: string;
    paid: string;
    outstanding: string;
    currency: string;
    settled: boolean;
};

/** Props supplied by the enrolment controller. */
type PageProps = {
    verified: boolean;
    email: string;
    summary: Summary;
};

/**
 * Step 3 of the enrolment wizard: confirm the enrolment is complete, prompt the
 * parent to verify their email if needed, and show what they owe.
 */
export default function ApplyComplete() {
    const { verified, email, summary } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Enrolment complete" />

            <PageHero
                eyebrow="Enrolment · Step 3 of 3"
                title="You're Almost There"
                description="Your account is ready. Verify your email, then log in to your parent portal to track your children's progress."
            />

            <section className="mx-auto max-w-3xl space-y-6 px-4 py-16 sm:px-6">
                <EnrolmentSteps current={3} />

                {/* Verification status */}
                <VerificationStatus verified={verified} email={email} />

                {/* Membership fee summary */}
                <MembershipSummaryCard summary={summary} />

                <CompletionActions />
            </section>
        </>
    );
}

/** Banner confirming the email is verified or prompting the parent to verify it. */
function VerificationStatus({
    verified,
    email,
}: {
    verified: boolean;
    email: string;
}) {
    return (
        <div
            className={
                verified
                    ? 'flex items-start gap-3 rounded-2xl border-2 border-green-600/40 bg-green-50 p-5'
                    : 'flex items-start gap-3 rounded-2xl border-2 border-gold/40 bg-gold/10 p-5'
            }
        >
            {verified ? (
                <BadgeCheck
                    className="mt-0.5 size-5 text-green-600"
                    aria-hidden="true"
                />
            ) : (
                <MailCheck
                    className="mt-0.5 size-5 text-gold"
                    aria-hidden="true"
                />
            )}
            <div className="space-y-2 text-sm">
                <p className="font-medium text-ink">
                    {verified
                        ? 'Your email is verified'
                        : 'Verify your email address'}
                </p>
                <p className="text-slate-ink">
                    {verified ? (
                        <>
                            {email} is confirmed. You can log in to your parent
                            portal at any time.
                        </>
                    ) : (
                        <>
                            We sent a verification link to{' '}
                            <span className="font-medium">{email}</span>.
                            Confirm it to unlock your member portal.
                        </>
                    )}
                </p>
                {!verified && (
                    <Button
                        asChild
                        variant="outline"
                        size="sm"
                        className="mt-1"
                    >
                        <Link
                            href={resendVerification.url()}
                            method="post"
                            as="button"
                        >
                            Resend verification email
                        </Link>
                    </Button>
                )}
            </div>
        </div>
    );
}

/** Card breaking down the membership contribution owed by the family. */
function MembershipSummaryCard({ summary }: { summary: Summary }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Membership contributions</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <dl className="space-y-2 text-sm">
                    <div className="flex items-center justify-between">
                        <dt className="text-slate-ink">Children enrolled</dt>
                        <dd className="font-medium text-ink">
                            {summary.children}
                        </dd>
                    </div>
                    {summary.fees.map((fee) => (
                        <div
                            key={fee.name}
                            className="flex items-center justify-between gap-4"
                        >
                            <dt className="text-slate-ink">
                                {fee.name}
                                {fee.class ? ` · ${fee.class}` : ''}
                            </dt>
                            <dd className="font-medium text-ink">
                                {summary.currency} {fee.amount} / month
                            </dd>
                        </div>
                    ))}
                    <div className="flex items-center justify-between border-t border-border pt-2">
                        <dt className="font-medium text-ink">Total</dt>
                        <dd className="font-semibold text-ink">
                            {summary.currency} {summary.total}
                        </dd>
                    </div>
                </dl>

                <div className="flex items-start gap-3 rounded-xl bg-muted p-4 text-sm">
                    <CircleAlert
                        className="mt-0.5 size-4 text-slate-ink"
                        aria-hidden="true"
                    />
                    <p className="text-slate-ink">
                        {summary.settled
                            ? 'Your membership contributions are up to date.'
                            : `You can complete your payment of ${summary.currency} ${summary.outstanding} from your parent portal once you log in.`}
                    </p>
                </div>
            </CardContent>
        </Card>
    );
}

/** Primary call-to-action buttons shown once enrolment is complete. */
function CompletionActions() {
    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:justify-center">
            <Button
                asChild
                size="lg"
                className="rounded-full bg-navy text-white hover:bg-navy-dark"
            >
                <Link href="/portal">Go to parent portal</Link>
            </Button>
            <Button asChild variant="outline" size="lg">
                <Link href="/">Back to home</Link>
            </Button>
        </div>
    );
}
