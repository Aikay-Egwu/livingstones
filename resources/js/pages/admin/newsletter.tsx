import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Send } from 'lucide-react';

import { Pagination } from '@/components/admin/pagination';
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
import type { Paginated } from '@/types';

/** A newsletter subscriber. */
type Subscriber = {
    id: number;
    email: string;
    status: string;
    confirmed_at: string | null;
};

/** A newsletter campaign. */
type Campaign = {
    id: number;
    subject: string;
    status: string;
    recipients_count: number | null;
    sent_at: string | null;
};

/** Props supplied by the admin newsletter controller. */
type PageProps = {
    subscribers: Paginated<Subscriber>;
    campaigns: Campaign[];
    stats: { confirmed: number; pending: number };
};

/** Compose newsletters and manage the subscriber list. */
export default function AdminNewsletter() {
    const { subscribers, campaigns, stats } = usePage<PageProps>().props;

    const form = useForm({ subject: '', body: '' });

    /** Save the composed campaign as a draft. */
    function saveDraft(event: React.FormEvent) {
        event.preventDefault();
        form.post('/admin/newsletter/campaigns', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    /** Queue a campaign for delivery to confirmed subscribers. */
    function send(campaign: Campaign) {
        if (
            !confirm(
                `Send “${campaign.subject}” to ${stats.confirmed} subscribers?`,
            )
        ) {
            return;
        }

        router.post(
            `/admin/newsletter/campaigns/${campaign.id}/send`,
            {},
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Newsletter" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Newsletter
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Compose monthly updates and manage subscribers.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-3xl">
                                {stats.confirmed}
                            </CardTitle>
                            <CardDescription>
                                Confirmed subscribers
                            </CardDescription>
                        </CardHeader>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-3xl">
                                {stats.pending}
                            </CardTitle>
                            <CardDescription>
                                Awaiting confirmation
                            </CardDescription>
                        </CardHeader>
                    </Card>
                </div>

                {/* Compose a new campaign */}
                <Card>
                    <CardHeader>
                        <CardTitle>Compose campaign</CardTitle>
                        <CardDescription>
                            Drafts can be sent once you are ready.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={saveDraft} className="space-y-4">
                            <div className="grid gap-2">
                                <Label htmlFor="subject">Subject *</Label>
                                <Input
                                    id="subject"
                                    value={form.data.subject}
                                    onChange={(e) =>
                                        form.setData('subject', e.target.value)
                                    }
                                    required
                                />
                                {form.errors.subject && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.subject}
                                    </p>
                                )}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="body">Message *</Label>
                                <textarea
                                    id="body"
                                    rows={6}
                                    value={form.data.body}
                                    onChange={(e) =>
                                        form.setData('body', e.target.value)
                                    }
                                    required
                                    className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                />
                                {form.errors.body && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.body}
                                    </p>
                                )}
                            </div>
                            <Button type="submit" disabled={form.processing}>
                                Save draft
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                {/* Campaign history */}
                <Card>
                    <CardHeader>
                        <CardTitle>Campaigns</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {campaigns.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No campaigns yet.
                            </p>
                        ) : (
                            campaigns.map((campaign) => (
                                <div
                                    key={campaign.id}
                                    className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {campaign.subject}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {campaign.status === 'sent'
                                                ? `Sent ${campaign.sent_at} to ${campaign.recipients_count} subscribers`
                                                : 'Draft'}
                                        </p>
                                    </div>
                                    {campaign.status === 'sent' ? (
                                        <Badge variant="secondary">
                                            Sent
                                        </Badge>
                                    ) : (
                                        <Button
                                            size="sm"
                                            onClick={() => send(campaign)}
                                        >
                                            <Send className="size-4" />
                                            Send
                                        </Button>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                {/* Subscriber list */}
                <Card>
                    <CardHeader>
                        <CardTitle>Subscribers</CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-left text-muted-foreground">
                                    <th className="py-2 pr-4 font-medium">
                                        Email
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Status
                                    </th>
                                    <th className="py-2 font-medium">
                                        Confirmed
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {subscribers.data.map((subscriber) => (
                                    <tr
                                        key={subscriber.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="py-3 pr-4">
                                            {subscriber.email}
                                        </td>
                                        <td className="py-3 pr-4">
                                            <Badge
                                                variant={
                                                    subscriber.status ===
                                                    'confirmed'
                                                        ? 'default'
                                                        : 'secondary'
                                                }
                                                className="capitalize"
                                            >
                                                {subscriber.status}
                                            </Badge>
                                        </td>
                                        <td className="py-3">
                                            {subscriber.confirmed_at ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>

                <Pagination paginator={subscribers} />
            </div>
        </>
    );
}

AdminNewsletter.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Newsletter', href: '/admin/newsletter' },
    ],
};
