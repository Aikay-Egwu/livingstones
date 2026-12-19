import { Head, useForm } from '@inertiajs/react';
import { Loader2, ShieldCheck } from 'lucide-react';

import { PageHero } from '@/components/marketing/page-hero';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ageGroups, commitments, site } from '@/lib/site';

/** Values submitted by the member application form. */
type ApplicationForm = {
    child_full_name: string;
    age_group: string;
    location: string;
    submitted_by_name: string;
    submitter_relationship: string;
    email: string;
    parent_whatsapp: string;
    child_whatsapp: string;
    commitment: string;
    notes: string;
};

/** Public membership application form capturing all required enrolment details. */
export default function Apply() {
    const { data, setData, post, processing, errors, recentlySuccessful } =
        useForm<ApplicationForm>({
            child_full_name: '',
            age_group: '',
            location: '',
            submitted_by_name: '',
            submitter_relationship: '',
            email: '',
            parent_whatsapp: '',
            child_whatsapp: '',
            commitment: '',
            notes: '',
        });

    /** Validate and submit the application to the backend. */
    function submit(event: React.FormEvent) {
        event.preventDefault();
        post('/apply', { preserveScroll: true });
    }

    if (recentlySuccessful) {
        return (
            <>
                <Head title="Application Received" />
                <PageHero
                    eyebrow="Thank You"
                    title="Application Received"
                    description="We have received your application and our team will be in touch shortly on WhatsApp to complete the enrolment."
                />
            </>
        );
    }

    return (
        <>
            <Head title="Become a Member" />

            <PageHero
                eyebrow="Enrolment"
                title="Become a Member"
                description={`Enrol a child in Living Stones Ministry. Our programmes are open to children aged ${site.ageRange}.`}
            />

            <section className="mx-auto max-w-3xl px-4 py-16 sm:px-6">
                <form
                    onSubmit={submit}
                    noValidate
                    className="space-y-8 rounded-3xl border-2 border-border bg-white p-6 sm:p-10"
                >
                    {/* Child details */}
                    <fieldset className="space-y-5">
                        <legend className="text-xl">Child&apos;s Details</legend>

                        <div className="grid gap-2">
                            <Label htmlFor="child_full_name">
                                Child&apos;s full name *
                            </Label>
                            <Input
                                id="child_full_name"
                                value={data.child_full_name}
                                onChange={(e) =>
                                    setData('child_full_name', e.target.value)
                                }
                                autoComplete="off"
                                required
                                aria-invalid={Boolean(errors.child_full_name)}
                                aria-describedby={
                                    errors.child_full_name
                                        ? 'child_full_name-error'
                                        : undefined
                                }
                            />
                            {errors.child_full_name && (
                                <p
                                    id="child_full_name-error"
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {errors.child_full_name}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="age_group">Age group *</Label>
                            <select
                                id="age_group"
                                value={data.age_group}
                                onChange={(e) =>
                                    setData('age_group', e.target.value)
                                }
                                required
                                aria-invalid={Boolean(errors.age_group)}
                                className="h-10 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            >
                                <option value="" disabled>
                                    Select an age group
                                </option>
                                {ageGroups.map((group) => (
                                    <option key={group.value} value={group.value}>
                                        {group.label}
                                    </option>
                                ))}
                            </select>
                            {errors.age_group && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {errors.age_group}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="location">Your location *</Label>
                            <Input
                                id="location"
                                value={data.location}
                                onChange={(e) =>
                                    setData('location', e.target.value)
                                }
                                placeholder="Town or city"
                                autoComplete="address-level2"
                                required
                                aria-invalid={Boolean(errors.location)}
                            />
                            {errors.location && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {errors.location}
                                </p>
                            )}
                        </div>
                    </fieldset>

                    {/* Submitter details */}
                    <fieldset className="space-y-5">
                        <legend className="text-xl">
                            Person Completing This Form
                        </legend>

                        <div className="grid gap-2">
                            <Label htmlFor="submitted_by_name">Full name *</Label>
                            <Input
                                id="submitted_by_name"
                                value={data.submitted_by_name}
                                onChange={(e) =>
                                    setData(
                                        'submitted_by_name',
                                        e.target.value,
                                    )
                                }
                                required
                                aria-invalid={Boolean(errors.submitted_by_name)}
                            />
                            {errors.submitted_by_name && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {errors.submitted_by_name}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="submitter_relationship">
                                Relationship to child *
                            </Label>
                            <Input
                                id="submitter_relationship"
                                value={data.submitter_relationship}
                                onChange={(e) =>
                                    setData(
                                        'submitter_relationship',
                                        e.target.value,
                                    )
                                }
                                placeholder="e.g. Parent, Guardian, Carer"
                                required
                                aria-invalid={Boolean(
                                    errors.submitter_relationship,
                                )}
                            />
                            {errors.submitter_relationship && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {errors.submitter_relationship}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="email">Email address</Label>
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(e) =>
                                    setData('email', e.target.value)
                                }
                                autoComplete="email"
                                aria-invalid={Boolean(errors.email)}
                            />
                            {errors.email && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {errors.email}
                                </p>
                            )}
                        </div>
                    </fieldset>

                    {/* Contact numbers */}
                    <fieldset className="space-y-5">
                        <legend className="text-xl">WhatsApp Numbers</legend>

                        <div className="grid gap-2">
                            <Label htmlFor="parent_whatsapp">
                                Parent / guardian WhatsApp number *
                            </Label>
                            <Input
                                id="parent_whatsapp"
                                type="tel"
                                value={data.parent_whatsapp}
                                onChange={(e) =>
                                    setData('parent_whatsapp', e.target.value)
                                }
                                autoComplete="tel"
                                required
                                aria-invalid={Boolean(errors.parent_whatsapp)}
                            />
                            {errors.parent_whatsapp && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {errors.parent_whatsapp}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="child_whatsapp">
                                Child WhatsApp number *
                            </Label>
                            <Input
                                id="child_whatsapp"
                                type="tel"
                                value={data.child_whatsapp}
                                onChange={(e) =>
                                    setData('child_whatsapp', e.target.value)
                                }
                                required
                                aria-invalid={Boolean(errors.child_whatsapp)}
                            />
                            {errors.child_whatsapp && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {errors.child_whatsapp}
                                </p>
                            )}
                        </div>
                    </fieldset>

                    {/* Commitment */}
                    <fieldset className="space-y-5">
                        <legend className="text-xl">
                            Giving Commitment *
                        </legend>
                        <p className="text-sm text-slate-ink">
                            Choose the standing order or direct debit schedule
                            you would like to set up.
                        </p>
                        <div className="space-y-3">
                            {commitments.map((option) => (
                                <label
                                    key={option.value}
                                    className="flex cursor-pointer items-center gap-3 rounded-2xl border-2 border-border px-5 py-4 transition-colors has-[:checked]:border-navy has-[:checked]:bg-navy-soft"
                                >
                                    <input
                                        type="radio"
                                        name="commitment"
                                        value={option.value}
                                        checked={
                                            data.commitment === option.value
                                        }
                                        onChange={(e) =>
                                            setData(
                                                'commitment',
                                                e.target.value,
                                            )
                                        }
                                        className="size-4 accent-[#00315e]"
                                        required
                                    />
                                    <span className="text-sm font-medium text-ink">
                                        {option.label}
                                    </span>
                                </label>
                            ))}
                        </div>
                        {errors.commitment && (
                            <p role="alert" className="text-sm text-destructive">
                                {errors.commitment}
                            </p>
                        )}
                    </fieldset>

                    <div className="grid gap-2">
                        <Label htmlFor="notes">
                            Anything else we should know?
                        </Label>
                        <textarea
                            id="notes"
                            value={data.notes}
                            onChange={(e) =>
                                setData('notes', e.target.value)
                            }
                            rows={4}
                            className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                    </div>

                    <div className="flex flex-col gap-4 border-t border-border pt-6 sm:flex-row sm:items-center sm:justify-between">
                        <p className="flex items-center gap-2 text-xs text-slate-ink">
                            <ShieldCheck
                                className="size-4 text-gold"
                                aria-hidden="true"
                            />
                            Your details are handled securely and never shared.
                        </p>
                        <Button
                            type="submit"
                            size="lg"
                            disabled={processing}
                            className="rounded-full bg-navy text-white hover:bg-navy-dark"
                        >
                            {processing && (
                                <Loader2 className="size-4 animate-spin" />
                            )}
                            Submit Application
                        </Button>
                    </div>
                </form>
            </section>
        </>
    );
}
