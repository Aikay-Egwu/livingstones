import { Head, useForm } from '@inertiajs/react';
import { Loader2, ShieldCheck } from 'lucide-react';

import { EnrolmentSteps } from '@/components/marketing/enrolment-steps';
import { PageHero } from '@/components/marketing/page-hero';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PasswordInput from '@/components/password-input';
import { site } from '@/lib/site';

/** Values submitted by step 1 of the enrolment wizard. */
type ParentForm = {
    name: string;
    email: string;
    gender: string;
    phone: string;
    password: string;
    password_confirmation: string;
};

/**
 * Step 1 of the enrolment wizard: register the parent. Submitting creates the
 * account, emails a verification link, and moves on to add children.
 */
export default function Apply() {
    const { data, setData, post, processing, errors } = useForm<ParentForm>({
        name: '',
        email: '',
        gender: '',
        phone: '',
        password: '',
        password_confirmation: '',
    });

    /** Validate and submit the parent details to the backend. */
    function submit(event: React.FormEvent) {
        event.preventDefault();
        post('/apply');
    }

    return (
        <>
            <Head title="Become a Member" />

            <PageHero
                eyebrow="Enrolment · Step 1 of 3"
                title="Become a Member"
                description={`Create your parent account to enrol a child. Our programmes are open to children aged ${site.ageRange}.`}
            />

            <section className="mx-auto max-w-3xl px-4 py-16 sm:px-6">
                <EnrolmentSteps current={1} />

                <form
                    onSubmit={submit}
                    noValidate
                    className="mt-8 space-y-8 rounded-3xl border-2 border-border bg-white p-6 sm:p-10"
                >
                    <fieldset className="space-y-5">
                        <legend className="text-xl">Your Details</legend>

                        <div className="grid gap-2">
                            <Label htmlFor="name">Full name *</Label>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                                autoComplete="name"
                                required
                                aria-invalid={Boolean(errors.name)}
                            />
                            {errors.name && (
                                <p role="alert" className="text-sm text-destructive">
                                    {errors.name}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="email">Email address *</Label>
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(e) =>
                                    setData('email', e.target.value)
                                }
                                autoComplete="email"
                                required
                                aria-invalid={Boolean(errors.email)}
                            />
                            {errors.email && (
                                <p role="alert" className="text-sm text-destructive">
                                    {errors.email}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <span className="text-sm font-medium">Gender *</span>
                            <div className="flex gap-3">
                                {[
                                    { value: 'male', label: 'Male' },
                                    { value: 'female', label: 'Female' },
                                ].map((option) => (
                                    <label
                                        key={option.value}
                                        className="flex flex-1 cursor-pointer items-center gap-3 rounded-2xl border-2 border-border px-5 py-3 transition-colors has-[:checked]:border-navy has-[:checked]:bg-navy-soft"
                                    >
                                        <input
                                            type="radio"
                                            name="gender"
                                            value={option.value}
                                            checked={
                                                data.gender === option.value
                                            }
                                            onChange={(e) =>
                                                setData(
                                                    'gender',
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
                            {errors.gender && (
                                <p role="alert" className="text-sm text-destructive">
                                    {errors.gender}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="phone">Phone number *</Label>
                            <Input
                                id="phone"
                                type="tel"
                                value={data.phone}
                                onChange={(e) =>
                                    setData('phone', e.target.value)
                                }
                                placeholder="WhatsApp-enabled number"
                                autoComplete="tel"
                                required
                                aria-invalid={Boolean(errors.phone)}
                            />
                            {errors.phone && (
                                <p role="alert" className="text-sm text-destructive">
                                    {errors.phone}
                                </p>
                            )}
                        </div>
                    </fieldset>

                    <fieldset className="space-y-5 border-t border-border pt-8">
                        <legend className="text-xl">Create a Password</legend>
                        <p className="text-sm text-slate-ink">
                            You will use this to sign in and track your
                            application.
                        </p>

                        <div className="grid gap-2">
                            <Label htmlFor="password">Password *</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                value={data.password}
                                onChange={(e) =>
                                    setData('password', e.target.value)
                                }
                                autoComplete="new-password"
                                required
                            />
                            {errors.password && (
                                <p role="alert" className="text-sm text-destructive">
                                    {errors.password}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Confirm password *
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                value={data.password_confirmation}
                                onChange={(e) =>
                                    setData(
                                        'password_confirmation',
                                        e.target.value,
                                    )
                                }
                                autoComplete="new-password"
                                required
                            />
                        </div>
                    </fieldset>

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
                            Create account & continue
                        </Button>
                    </div>
                </form>
            </section>
        </>
    );
}
