import { Form, Head, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';

type PageProps = {
    auth: Auth;
};

type Activity = {
    action: string;
    at: string | null;
};

/** Validation errors keyed by field name, as provided by Inertia's Form. */
type ProfileFormErrors = Record<string, string | undefined>;

// Friendly labels for the audit actions shown in the activity list.
const ACTIVITY_LABELS: Record<string, string> = {
    'auth.login': 'Signed in',
    'auth.logout': 'Signed out',
    created: 'Account created',
    updated: 'Profile updated',
    deleted: 'Account deleted',
};

export default function Profile({
    mustVerifyEmail,
    status,
    activities,
}: {
    mustVerifyEmail: boolean;
    status?: string;
    activities: Activity[];
}) {
    const { auth } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Profile settings</h1>

            <div className="space-y-6">
                <ProfileHeader />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <ProfileFormContent
                            user={auth.user}
                            errors={errors}
                            processing={processing}
                            status={status}
                            mustVerifyEmail={mustVerifyEmail}
                        />
                    )}
                </Form>

                <ProfileActivity activities={activities} />
            </div>

            <DeleteUser />
        </>
    );
}

/** Section heading above the profile settings form. */
function ProfileHeader() {
    return (
        <Heading
            variant="small"
            title="Profile"
            description="Update your name and email address"
        />
    );
}

/** Editable profile fields, verification notice, and save action inside the form. */
function ProfileFormContent({
    user,
    errors,
    processing,
    status,
    mustVerifyEmail,
}: {
    user: Auth['user'];
    errors: ProfileFormErrors;
    processing: boolean;
    status?: string;
    mustVerifyEmail: boolean;
}) {
    return (
        <>
            <ProfileField
                id="name"
                label="Name"
                name="name"
                defaultValue={user.name}
                autoComplete="name"
                placeholder="Full name"
                required
                error={errors.name}
            />

            <ProfileField
                id="email"
                label="Email address"
                name="email"
                type="email"
                defaultValue={user.email}
                autoComplete="username"
                placeholder="Email address"
                required
                error={errors.email}
            />

            <ProfileField
                id="phone"
                label="Phone"
                name="phone"
                type="tel"
                defaultValue={user.phone ?? ''}
                autoComplete="tel"
                placeholder="Phone number"
                error={errors.phone}
            />

            <ProfileField
                id="whatsapp"
                label="WhatsApp"
                name="whatsapp"
                type="tel"
                defaultValue={user.whatsapp ?? ''}
                placeholder="WhatsApp number"
                error={errors.whatsapp}
            />

            <ProfileField
                id="location"
                label="Location"
                name="location"
                defaultValue={user.location ?? ''}
                autoComplete="address-level2"
                placeholder="City or region"
                error={errors.location}
            />

            {mustVerifyEmail && user.email_verified_at === null && (
                <div>
                    <p className="-mt-4 text-sm text-muted-foreground">
                        Your email address is unverified.{' '}
                        <Link
                            href={send()}
                            as="button"
                            className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                        >
                            Click here to re-send the verification email.
                        </Link>
                    </p>

                    {status === 'verification-link-sent' && (
                        <div className="mt-2 text-sm font-medium text-green-600">
                            A new verification link has been sent to your email
                            address.
                        </div>
                    )}
                </div>
            )}

            <div className="flex items-center gap-4">
                <Button
                    disabled={processing}
                    data-test="update-profile-button"
                >
                    Save
                </Button>
            </div>
        </>
    );
}

/** A single labelled form input with its validation error. */
function ProfileField({
    id,
    label,
    name,
    defaultValue,
    type,
    autoComplete,
    placeholder,
    required,
    error,
}: {
    id: string;
    label: string;
    name: string;
    defaultValue?: string;
    type?: string;
    autoComplete?: string;
    placeholder?: string;
    required?: boolean;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>

            <Input
                id={id}
                type={type}
                className="mt-1 block w-full"
                defaultValue={defaultValue}
                name={name}
                required={required}
                autoComplete={autoComplete}
                placeholder={placeholder}
            />

            <InputError className="mt-2" message={error} />
        </div>
    );
}

/** Recent account activity log with friendly action labels. */
function ProfileActivity({ activities }: { activities: Activity[] }) {
    return (
        <div className="space-y-3">
            <Heading
                variant="small"
                title="Recent account activity"
                description="Your latest account actions, recorded for security."
            />

            {activities.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    No account activity recorded yet.
                </p>
            ) : (
                <ul className="divide-y rounded-lg border">
                    {activities.map((activity, index) => (
                        <li
                            key={index}
                            className="flex items-center justify-between px-4 py-2 text-sm"
                        >
                            <span>
                                {ACTIVITY_LABELS[activity.action] ??
                                    activity.action}
                            </span>
                            <span className="text-muted-foreground">
                                {activity.at
                                    ? new Date(
                                          activity.at,
                                      ).toLocaleString()
                                    : ''}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
