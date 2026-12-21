import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Loader2, MailCheck, UserPlus } from 'lucide-react';

import { EnrolmentSteps } from '@/components/marketing/enrolment-steps';
import { PageHero } from '@/components/marketing/page-hero';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** A child already added during enrolment. */
type Child = {
    id: number;
    first_name: string;
    last_name: string;
    age_group: string;
    date_of_birth: string | null;
};

/** Props supplied by the enrolment controller. */
type PageProps = {
    verified: boolean;
    email: string;
    children: Child[];
};

/** Values captured by the add-child form. */
type ChildForm = {
    first_name: string;
    last_name: string;
    date_of_birth: string;
    whatsapp: string;
    notes: string;
    action: 'save' | 'save_and_add';
};

/** Map a date of birth to the ministry age group, mirroring the backend rule. */
function ageGroupFor(dateOfBirth: string): string | null {
    if (!dateOfBirth) {
        return null;
    }

    const born = new Date(dateOfBirth);
    const age = Math.floor(
        (Date.now() - born.getTime()) / (365.25 * 24 * 60 * 60 * 1000),
    );

    if (Number.isNaN(age)) {
        return null;
    }

    if (age <= 8) {
        return 'Ages 5–8';
    }
    if (age <= 12) {
        return 'Ages 9–12';
    }
    return 'Ages 13–16';
}

/**
 * Step 2 of the enrolment wizard: add children. The parent can submit to
 * finish, or submit and add another child.
 */
export default function ApplyChildren() {
    const { verified, email, children } = usePage<PageProps>().props;

    const form = useForm<ChildForm>({
        first_name: '',
        last_name: '',
        date_of_birth: '',
        whatsapp: '',
        notes: '',
        action: 'save',
    });

    /** Submit the child with the chosen action (finish or keep adding). */
    function submit(action: ChildForm['action']) {
        form.transform((data) => ({ ...data, action }));
        form.post('/apply/children', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    const ageHint = ageGroupFor(form.data.date_of_birth);

    return (
        <>
            <Head title="Add your children" />

            <PageHero
                eyebrow="Enrolment · Step 2 of 3"
                title="Add Your Children"
                description="Register each child you would like to enrol. You can add as many as you need."
            />

            <section className="mx-auto max-w-3xl space-y-6 px-4 py-16 sm:px-6">
                <EnrolmentSteps current={2} />

                {/* Email verification prompt */}
                {!verified && (
                    <div className="flex items-start gap-3 rounded-2xl border-2 border-gold/40 bg-gold/10 p-5">
                        <MailCheck
                            className="mt-0.5 size-5 text-gold"
                            aria-hidden="true"
                        />
                        <div className="text-sm">
                            <p className="font-medium text-ink">
                                Verify your email address
                            </p>
                            <p className="text-slate-ink">
                                We sent a verification link to{' '}
                                <span className="font-medium">{email}</span>.
                                Confirm it to unlock your member portal, then log
                                in to track your progress.
                            </p>
                        </div>
                    </div>
                )}

                {/* Add child form */}
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit('save');
                    }}
                    noValidate
                    className="space-y-6 rounded-3xl border-2 border-border bg-white p-6 sm:p-10"
                >
                    <fieldset className="space-y-5">
                        <legend className="text-xl">Child Details</legend>

                        <div className="grid gap-5 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="first_name">
                                    First name *
                                </Label>
                                <Input
                                    id="first_name"
                                    value={form.data.first_name}
                                    onChange={(e) =>
                                        form.setData(
                                            'first_name',
                                            e.target.value,
                                        )
                                    }
                                    autoComplete="off"
                                    required
                                    aria-invalid={Boolean(
                                        form.errors.first_name,
                                    )}
                                />
                                {form.errors.first_name && (
                                    <p
                                        role="alert"
                                        className="text-sm text-destructive"
                                    >
                                        {form.errors.first_name}
                                    </p>
                                )}
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="last_name">Last name *</Label>
                                <Input
                                    id="last_name"
                                    value={form.data.last_name}
                                    onChange={(e) =>
                                        form.setData(
                                            'last_name',
                                            e.target.value,
                                        )
                                    }
                                    autoComplete="off"
                                    required
                                    aria-invalid={Boolean(
                                        form.errors.last_name,
                                    )}
                                />
                                {form.errors.last_name && (
                                    <p
                                        role="alert"
                                        className="text-sm text-destructive"
                                    >
                                        {form.errors.last_name}
                                    </p>
                                )}
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="date_of_birth">
                                Date of birth *
                            </Label>
                            <Input
                                id="date_of_birth"
                                type="date"
                                value={form.data.date_of_birth}
                                onChange={(e) =>
                                    form.setData(
                                        'date_of_birth',
                                        e.target.value,
                                    )
                                }
                                required
                                aria-invalid={Boolean(
                                    form.errors.date_of_birth,
                                )}
                            />
                            {ageHint && (
                                <p className="text-xs text-slate-ink">
                                    Age group: {ageHint}
                                </p>
                            )}
                            {form.errors.date_of_birth && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {form.errors.date_of_birth}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="whatsapp">
                                Child WhatsApp number
                            </Label>
                            <Input
                                id="whatsapp"
                                type="tel"
                                value={form.data.whatsapp}
                                onChange={(e) =>
                                    form.setData('whatsapp', e.target.value)
                                }
                                placeholder="Optional"
                                aria-invalid={Boolean(form.errors.whatsapp)}
                            />
                            {form.errors.whatsapp && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {form.errors.whatsapp}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="notes">
                                Anything else we should know?
                            </Label>
                            <textarea
                                id="notes"
                                value={form.data.notes}
                                onChange={(e) =>
                                    form.setData('notes', e.target.value)
                                }
                                rows={3}
                                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            />
                        </div>
                    </fieldset>

                    <div className="flex flex-col gap-3 border-t border-border pt-6 sm:flex-row sm:justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            size="lg"
                            disabled={form.processing}
                            onClick={() => submit('save_and_add')}
                        >
                            {form.processing && (
                                <Loader2 className="size-4 animate-spin" />
                            )}
                            <UserPlus className="size-4" />
                            Submit &amp; add another child
                        </Button>
                        <Button
                            type="submit"
                            size="lg"
                            disabled={form.processing}
                            className="rounded-full bg-navy text-white hover:bg-navy-dark"
                        >
                            {form.processing && (
                                <Loader2 className="size-4 animate-spin" />
                            )}
                            Submit
                        </Button>
                    </div>
                </form>

                {/* Children added so far */}
                <Card>
                    <CardHeader className="flex-row items-center justify-between space-y-0">
                        <CardTitle>Children added</CardTitle>
                        {children.length > 0 && (
                            <Button asChild variant="ghost" size="sm">
                                <Link href="/apply/complete">
                                    Finish setup
                                </Link>
                            </Button>
                        )}
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {children.length === 0 ? (
                            <p className="text-sm text-slate-ink">
                                No children added yet.
                            </p>
                        ) : (
                            children.map((child) => (
                                <div
                                    key={child.id}
                                    className="flex items-center justify-between rounded-lg border p-3"
                                >
                                    <p className="font-medium text-ink">
                                        {child.first_name} {child.last_name}
                                    </p>
                                    <span className="text-xs text-slate-ink">
                                        {child.age_group}
                                    </span>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </section>
        </>
    );
}
