import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Download, Eye, Send, Trash2, Upload } from 'lucide-react';
import { useState } from 'react';

import { Pagination } from '@/components/admin/pagination';
import { Badge } from '@/components/admin/badge';
import { AdminEmptyState } from '@/components/admin/empty-state';
import { AdminPageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/admin/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated } from '@/types';

/** Headline newsletter metrics. */
type Stats = {
    total: number;
    confirmed: number;
    pending: number;
    unsubscribed: number;
    drafts: number;
    scheduled: number;
    sent: number;
    openRate: number;
    clickRate: number;
};

/** A subscriber row. */
type Subscriber = {
    id: number;
    email: string;
    name: string | null;
    status: string;
    tags: string[];
    source: string | null;
    confirmed_at: string | null;
    last_sent_at: string | null;
};

/** A campaign row. */
type Campaign = {
    id: number;
    subject: string;
    slug: string | null;
    preview_text: string | null;
    body: string;
    status: string;
    segment_id: number | null;
    segment: string | null;
    recipients_count: number | null;
    sent_at: string | null;
    scheduled_at: string | null;
    opens: number;
    clicks: number;
};

/** A targeting segment. */
type Segment = {
    id: number;
    name: string;
    description: string;
    tag: string | null;
    status: string | null;
    role: string | null;
    subscribers_count: number;
};

/** Per-campaign engagement figures. */
type Analytics = {
    subject: string;
    recipients: number;
    opens: number;
    clicks: number;
};

/** Result returned after a CSV import. */
type ImportResult = {
    imported: number;
    skipped: number;
    errors: { line: number; message: string }[];
};

/** Active subscriber filters. */
type Filters = {
    status: string | null;
    search: string | null;
    segment: number | null;
};

/** Props supplied by the admin newsletter controller. */
type PageProps = {
    stats: Stats;
    analytics: Analytics[];
    subscribers: Paginated<Subscriber>;
    campaigns: Campaign[];
    segments: Segment[];
    filters: Filters;
    importResult?: ImportResult;
};

const STATUSES = ['pending', 'confirmed', 'unsubscribed'];
const ROLES = ['parent', 'staff', 'admin'];

/** Newsletter console: subscribers, segments, campaigns, and analytics. */
export default function AdminNewsletter() {
    const {
        stats,
        analytics,
        subscribers,
        campaigns,
        segments,
        filters,
        importResult,
    } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Newsletter" />

            <div className="admin-page">
                <AdminPageHeader
                    title="Newsletter"
                    description="Manage subscribers, segments, and campaigns."
                    actions={
                        <Button asChild variant="outline">
                            <a
                                href="/newsletter/archive"
                                target="_blank"
                                rel="noreferrer"
                            >
                                <Eye className="size-4" />
                                View public archive
                            </a>
                        </Button>
                    }
                />

                <StatsGrid stats={stats} />

                {importResult && <ImportSummary result={importResult} />}

                <SegmentsCard segments={segments} />
                <SubscribersCard
                    subscribers={subscribers}
                    segments={segments}
                    filters={filters}
                />
                <CampaignsCard campaigns={campaigns} segments={segments} />
                <AnalyticsCard analytics={analytics} />
            </div>
        </>
    );
}

/** Headline metric cards. */
function StatsGrid({ stats }: { stats: Stats }) {
    const cards = [
        { label: 'Confirmed', value: stats.confirmed },
        { label: 'Pending', value: stats.pending },
        { label: 'Unsubscribed', value: stats.unsubscribed },
        { label: 'Campaigns sent', value: stats.sent },
        { label: 'Open rate', value: `${stats.openRate}%` },
        { label: 'Click rate', value: `${stats.clickRate}%` },
    ];

    return (
        <div className="grid grid-cols-2 gap-px overflow-hidden rounded-xl border bg-border shadow-[0_1px_3px_0_rgba(0,0,0,0.10),0_1px_2px_-1px_rgba(0,0,0,0.10)] sm:grid-cols-3 lg:grid-cols-6">
            {cards.map((card) => (
                <div key={card.label} className="bg-card px-4 py-3.5">
                    <p className="font-mono text-[10px] leading-4 tracking-[0.13em] text-slate-ink uppercase">
                        {card.label}
                    </p>
                    <p className="mt-1 text-[1.9rem] leading-none font-semibold">
                        {card.value}
                    </p>
                </div>
            ))}
        </div>
    );
}

/** Import outcome with any per-row errors. */
function ImportSummary({ result }: { result: ImportResult }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Last import</CardTitle>
                <CardDescription>
                    {result.imported} imported · {result.skipped} skipped
                </CardDescription>
            </CardHeader>
            {result.errors.length > 0 && (
                <CardContent>
                    <ul className="space-y-1 text-sm text-destructive">
                        {result.errors.slice(0, 20).map((error, index) => (
                            <li key={index}>
                                Line {error.line}: {error.message}
                            </li>
                        ))}
                    </ul>
                </CardContent>
            )}
        </Card>
    );
}

/** Create and list targeting segments. */
function SegmentsCard({ segments }: { segments: Segment[] }) {
    const form = useForm({ name: '', tag: '', status: '', role: '' });

    /** Persist the new segment. */
    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            name: data.name,
            tag: data.tag || null,
            status: data.status || null,
            role: data.role || null,
        }));
        form.post('/admin/newsletter/segments', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Segments</CardTitle>
                <CardDescription>
                    Target campaigns by tag, status, or member role.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {segments.length === 0 ? (
                    <AdminEmptyState
                        title="No segments yet"
                        description="Group subscribers by tag, status, or member role to target a campaign."
                    />
                ) : (
                    <ul className="space-y-2">
                        {segments.map((segment) => (
                            <li
                                key={segment.id}
                                className="flex items-center justify-between gap-3 rounded-lg border p-3"
                            >
                                <div>
                                    <p className="font-medium">
                                        {segment.name}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {segment.description} ·{' '}
                                        {segment.subscribers_count} subscribers
                                    </p>
                                </div>
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={() =>
                                        router.delete(
                                            `/admin/newsletter/segments/${segment.id}`,
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}

                <form onSubmit={submit} className="grid gap-3 sm:grid-cols-5">
                    <div className="grid gap-1 sm:col-span-2">
                        <Label htmlFor="segment-name">Name</Label>
                        <Input
                            id="segment-name"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            required
                        />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="segment-tag">Tag</Label>
                        <Input
                            id="segment-tag"
                            value={form.data.tag}
                            onChange={(e) =>
                                form.setData('tag', e.target.value)
                            }
                        />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="segment-status">Status</Label>
                        <select
                            id="segment-status"
                            value={form.data.status}
                            onChange={(e) =>
                                form.setData('status', e.target.value)
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="">Any</option>
                            {STATUSES.map((status) => (
                                <option key={status} value={status}>
                                    {status}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="segment-role">Role</Label>
                        <select
                            id="segment-role"
                            value={form.data.role}
                            onChange={(e) =>
                                form.setData('role', e.target.value)
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="">Any</option>
                            {ROLES.map((role) => (
                                <option key={role} value={role}>
                                    {role}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="sm:col-span-5">
                        <Button type="submit" disabled={form.processing}>
                            Add segment
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}

/** Subscriber list with filters, import/export, and GDPR actions. */
function SubscribersCard({
    subscribers,
    segments,
    filters,
}: {
    subscribers: Paginated<Subscriber>;
    segments: Segment[];
    filters: Filters;
}) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const [search, setSearch] = useState(filters.search ?? '');

    const addForm = useForm({ email: '', name: '', status: 'confirmed' });

    /** Reload the list with updated filters. */
    function apply(next: Partial<Filters>) {
        const merged = { ...filters, ...next };
        const params: Record<string, string | number> = {};
        if (merged.status) params.status = merged.status;
        if (merged.search) params.search = merged.search;
        if (merged.segment) params.segment = merged.segment;
        router.get('/admin/newsletter', params, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    /** Add a subscriber manually. */
    function addSubscriber(event: React.FormEvent) {
        event.preventDefault();
        addForm.transform((data) => ({
            email: data.email,
            name: data.name || null,
            status: data.status,
        }));
        addForm.post('/admin/newsletter/subscribers', {
            preserveScroll: true,
            onSuccess: () => addForm.reset(),
        });
    }

    return (
        <Card>
            <CardHeader className="flex flex-row items-start justify-between gap-4">
                <div>
                    <CardTitle>Subscribers</CardTitle>
                    <CardDescription>
                        {subscribers.total} total · import, export, and manage.
                    </CardDescription>
                </div>
                <Button asChild variant="outline" size="sm">
                    <a href="/admin/newsletter/subscribers/export">
                        <Download className="size-4" />
                        Export CSV
                    </a>
                </Button>
            </CardHeader>
            <CardContent className="space-y-4">
                {/* Filters */}
                <SubscriberFilters
                    search={search}
                    onSearchChange={setSearch}
                    onSearch={() => apply({ search })}
                    status={filters.status}
                    segment={filters.segment}
                    segments={segments}
                    onStatusChange={(status) => apply({ status })}
                    onSegmentChange={(segment) => apply({ segment })}
                />

                {/* Import + add */}
                <div className="grid gap-4 lg:grid-cols-2">
                    <AddSubscriberForm
                        email={addForm.data.email}
                        name={addForm.data.name}
                        emailError={addForm.errors.email}
                        processing={addForm.processing}
                        onEmailChange={(value) =>
                            addForm.setData('email', value)
                        }
                        onNameChange={(value) => addForm.setData('name', value)}
                        onSubmit={addSubscriber}
                    />

                    <ImportForm />
                </div>

                {/* Table */}
                <SubscriberTable
                    subscribers={subscribers.data}
                    editingId={editingId}
                    onEdit={setEditingId}
                    onDone={() => setEditingId(null)}
                />

                <Pagination paginator={subscribers} />
            </CardContent>
        </Card>
    );
}

/** Props for the subscriber filter bar. */
type SubscriberFiltersProps = {
    search: string;
    onSearchChange: (value: string) => void;
    onSearch: () => void;
    status: string | null;
    segment: number | null;
    segments: Segment[];
    onStatusChange: (status: string | null) => void;
    onSegmentChange: (segment: number | null) => void;
};

/** Free-text search plus status and segment dropdowns for the list. */
function SubscriberFilters({
    search,
    onSearchChange,
    onSearch,
    status,
    segment,
    segments,
    onStatusChange,
    onSegmentChange,
}: SubscriberFiltersProps) {
    return (
        <div className="grid gap-3 sm:grid-cols-3">
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    onSearch();
                }}
                className="flex gap-2"
            >
                <Input
                    value={search}
                    onChange={(e) => onSearchChange(e.target.value)}
                    placeholder="Search email or name…"
                />
                <Button type="submit" variant="outline">
                    Search
                </Button>
            </form>
            <select
                value={status ?? ''}
                onChange={(e) => onStatusChange(e.target.value || null)}
                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
            >
                <option value="">All statuses</option>
                {STATUSES.map((option) => (
                    <option key={option} value={option}>
                        {option}
                    </option>
                ))}
            </select>
            <select
                value={segment ?? ''}
                onChange={(e) =>
                    onSegmentChange(
                        e.target.value ? Number(e.target.value) : null,
                    )
                }
                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
            >
                <option value="">All subscribers</option>
                {segments.map((option) => (
                    <option key={option.id} value={option.id}>
                        {option.name}
                    </option>
                ))}
            </select>
        </div>
    );
}

/** Props for the manual add-subscriber form. */
type AddSubscriberFormProps = {
    email: string;
    name: string;
    emailError?: string;
    processing: boolean;
    onEmailChange: (value: string) => void;
    onNameChange: (value: string) => void;
    onSubmit: (event: React.FormEvent) => void;
};

/** Create a single subscriber manually. */
function AddSubscriberForm({
    email,
    name,
    emailError,
    processing,
    onEmailChange,
    onNameChange,
    onSubmit,
}: AddSubscriberFormProps) {
    return (
        <form onSubmit={onSubmit} className="space-y-2">
            <Label htmlFor="sub-email">Add subscriber</Label>
            <Input
                id="sub-email"
                type="email"
                value={email}
                onChange={(e) => onEmailChange(e.target.value)}
                placeholder="email@example.com"
                required
            />
            {emailError && (
                <p className="text-xs text-destructive">{emailError}</p>
            )}
            <Input
                value={name}
                onChange={(e) => onNameChange(e.target.value)}
                placeholder="Name (optional)"
            />
            <Button type="submit" disabled={processing}>
                Add
            </Button>
        </form>
    );
}

/** Props for the subscriber table. */
type SubscriberTableProps = {
    subscribers: Subscriber[];
    editingId: number | null;
    onEdit: (id: number) => void;
    onDone: () => void;
};

/** Subscriber list that swaps a row for its inline edit form. */
function SubscriberTable({
    subscribers,
    editingId,
    onEdit,
    onDone,
}: SubscriberTableProps) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <thead>
                    <tr className="border-b text-left text-muted-foreground">
                        <th className="py-2 pr-4 font-medium">Email</th>
                        <th className="py-2 pr-4 font-medium">Status</th>
                        <th className="py-2 pr-4 font-medium">Tags</th>
                        <th className="py-2 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    {subscribers.map((subscriber) =>
                        editingId === subscriber.id ? (
                            <SubscriberEditRow
                                key={subscriber.id}
                                subscriber={subscriber}
                                onDone={onDone}
                            />
                        ) : (
                            <SubscriberRow
                                key={subscriber.id}
                                subscriber={subscriber}
                                onEdit={() => onEdit(subscriber.id)}
                            />
                        ),
                    )}
                </tbody>
            </table>
        </div>
    );
}

/** Props for a read-only subscriber row. */
type SubscriberRowProps = {
    subscriber: Subscriber;
    onEdit: () => void;
};

/** A read-only subscriber row with edit and GDPR actions. */
function SubscriberRow({ subscriber, onEdit }: SubscriberRowProps) {
    return (
        <tr className="border-b last:border-0">
            <td className="py-3 pr-4">
                <p>{subscriber.email}</p>
                {subscriber.name && (
                    <p className="text-xs text-muted-foreground">
                        {subscriber.name}
                    </p>
                )}
            </td>
            <td className="py-3 pr-4">
                <Badge
                    variant={
                        subscriber.status === 'confirmed'
                            ? 'default'
                            : 'secondary'
                    }
                    className="capitalize"
                >
                    {subscriber.status}
                </Badge>
            </td>
            <td className="py-3 pr-4 text-xs text-muted-foreground">
                {subscriber.tags.join(', ') || '—'}
            </td>
            <td className="flex flex-wrap gap-1 py-3">
                <Button size="sm" variant="ghost" onClick={onEdit}>
                    Edit
                </Button>
                <a
                    className="inline-flex h-8 items-center rounded-md px-2 text-xs text-muted-foreground hover:text-foreground"
                    href={`/admin/newsletter/subscribers/${subscriber.id}/export`}
                    target="_blank"
                    rel="noreferrer"
                >
                    GDPR export
                </a>
                <Button
                    size="sm"
                    variant="ghost"
                    onClick={() => {
                        if (
                            confirm(`Erase all data for ${subscriber.email}?`)
                        ) {
                            router.delete(
                                `/admin/newsletter/subscribers/${subscriber.id}/erase`,
                                {
                                    preserveScroll: true,
                                },
                            );
                        }
                    }}
                >
                    <Trash2 className="size-4" />
                </Button>
            </td>
        </tr>
    );
}

/** A subscriber row that can be edited inline. */
function SubscriberEditRow({
    subscriber,
    onDone,
}: {
    subscriber: Subscriber;
    onDone: () => void;
}) {
    const form = useForm({
        email: subscriber.email,
        name: subscriber.name ?? '',
        tags: subscriber.tags.join(', '),
        status: subscriber.status,
    });

    /** Save edits and close the inline form. */
    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            email: data.email,
            name: data.name || null,
            status: data.status,
            tags: data.tags
                ? data.tags
                      .split(',')
                      .map((tag) => tag.trim())
                      .filter(Boolean)
                : [],
        }));
        form.patch(`/admin/newsletter/subscribers/${subscriber.id}`, {
            preserveScroll: true,
            onSuccess: onDone,
        });
    }

    return (
        <tr className="border-b bg-muted/40 last:border-0">
            <td colSpan={4} className="py-3">
                <form
                    onSubmit={submit}
                    className="grid gap-3 sm:grid-cols-4 sm:items-end"
                >
                    <div className="grid gap-1">
                        <Label htmlFor={`email-${subscriber.id}`}>Email</Label>
                        <Input
                            id={`email-${subscriber.id}`}
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor={`name-${subscriber.id}`}>Name</Label>
                        <Input
                            id={`name-${subscriber.id}`}
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor={`tags-${subscriber.id}`}>Tags</Label>
                        <Input
                            id={`tags-${subscriber.id}`}
                            value={form.data.tags}
                            onChange={(e) =>
                                form.setData('tags', e.target.value)
                            }
                            placeholder="comma, separated"
                        />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor={`status-${subscriber.id}`}>
                            Status
                        </Label>
                        <select
                            id={`status-${subscriber.id}`}
                            value={form.data.status}
                            onChange={(e) =>
                                form.setData('status', e.target.value)
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            {STATUSES.map((status) => (
                                <option key={status} value={status}>
                                    {status}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="flex gap-2 sm:col-span-4">
                        <Button type="submit" disabled={form.processing}>
                            Save
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onDone}
                        >
                            Cancel
                        </Button>
                    </div>
                </form>
            </td>
        </tr>
    );
}

/** CSV import control. */
function ImportForm() {
    const form = useForm<{ file: File | null }>({ file: null });

    /** Upload the CSV for server-side import. */
    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post('/admin/newsletter/subscribers/import', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <form onSubmit={submit} className="space-y-2">
            <Label htmlFor="import-file">
                Import CSV (email, name, tags, status)
            </Label>
            <Input
                id="import-file"
                type="file"
                accept=".csv,text/csv"
                onChange={(e) =>
                    form.setData('file', e.target.files?.[0] ?? null)
                }
            />
            {form.errors.file && (
                <p className="text-xs text-destructive">{form.errors.file}</p>
            )}
            <Button type="submit" variant="outline" disabled={form.processing}>
                <Upload className="size-4" />
                Import
            </Button>
        </form>
    );
}

/** Campaign builder and history. */
function CampaignsCard({
    campaigns,
    segments,
}: {
    campaigns: Campaign[];
    segments: Segment[];
}) {
    const form = useForm({
        subject: '',
        preview_text: '',
        body: '',
        segment_id: '' as string,
    });

    /** Save a new draft campaign. */
    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            subject: data.subject,
            preview_text: data.preview_text || null,
            body: data.body,
            segment_id: data.segment_id ? Number(data.segment_id) : null,
        }));
        form.post('/admin/newsletter/campaigns', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Campaigns</CardTitle>
                <CardDescription>
                    Compose, preview, test, schedule, and send.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-6">
                <form
                    onSubmit={submit}
                    className="space-y-3 rounded-lg border p-4"
                >
                    <div className="grid gap-2 sm:grid-cols-2">
                        <div className="grid gap-1">
                            <Label htmlFor="campaign-subject">Subject</Label>
                            <Input
                                id="campaign-subject"
                                value={form.data.subject}
                                onChange={(e) =>
                                    form.setData('subject', e.target.value)
                                }
                                required
                            />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="campaign-preview">
                                Preview text
                            </Label>
                            <Input
                                id="campaign-preview"
                                value={form.data.preview_text}
                                onChange={(e) =>
                                    form.setData('preview_text', e.target.value)
                                }
                            />
                        </div>
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="campaign-body">
                            Body (HTML — sanitized on save)
                        </Label>
                        <textarea
                            id="campaign-body"
                            rows={5}
                            value={form.data.body}
                            onChange={(e) =>
                                form.setData('body', e.target.value)
                            }
                            required
                            className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                    </div>
                    <div className="grid gap-1 sm:max-w-xs">
                        <Label htmlFor="campaign-segment">Segment</Label>
                        <select
                            id="campaign-segment"
                            value={form.data.segment_id}
                            onChange={(e) =>
                                form.setData('segment_id', e.target.value)
                            }
                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="">All confirmed subscribers</option>
                            {segments.map((segment) => (
                                <option key={segment.id} value={segment.id}>
                                    {segment.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <Button type="submit" disabled={form.processing}>
                        Save draft
                    </Button>
                </form>

                {campaigns.length === 0 ? (
                    <AdminEmptyState
                        title="No campaigns yet"
                        description="Write a draft above, then send it to a segment when it is ready."
                    />
                ) : (
                    <ul className="space-y-3">
                        {campaigns.map((campaign) => (
                            <CampaignRow
                                key={campaign.id}
                                campaign={campaign}
                            />
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

/** A single campaign with its delivery actions. */
function CampaignRow({ campaign }: { campaign: Campaign }) {
    const [scheduledAt, setScheduledAt] = useState('');

    const canSend = !['sending', 'sent'].includes(campaign.status);

    return (
        <li className="space-y-3 rounded-lg border p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p className="font-medium">{campaign.subject}</p>
                    <p className="text-xs text-muted-foreground">
                        <StatusBadge status={campaign.status} />
                        {campaign.segment && ` · ${campaign.segment}`}
                        {campaign.recipients_count !== null &&
                            campaign.status === 'sent' &&
                            ` · ${campaign.recipients_count} recipients`}
                        {campaign.sent_at && ` · sent ${campaign.sent_at}`}
                        {campaign.scheduled_at &&
                            ` · scheduled ${campaign.scheduled_at}`}
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-1">
                    <Button asChild size="sm" variant="ghost">
                        <a
                            href={`/admin/newsletter/campaigns/${campaign.id}/preview`}
                            target="_blank"
                            rel="noreferrer"
                        >
                            <Eye className="size-4" />
                            Preview
                        </a>
                    </Button>
                    <Button
                        size="sm"
                        variant="ghost"
                        onClick={() =>
                            router.post(
                                `/admin/newsletter/campaigns/${campaign.id}/test`,
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        Test
                    </Button>
                    {canSend && (
                        <Button
                            size="sm"
                            onClick={() => {
                                if (
                                    confirm(`Send “${campaign.subject}” now?`)
                                ) {
                                    router.post(
                                        `/admin/newsletter/campaigns/${campaign.id}/send`,
                                        {},
                                        { preserveScroll: true },
                                    );
                                }
                            }}
                        >
                            <Send className="size-4" />
                            Send
                        </Button>
                    )}
                    <Button
                        size="sm"
                        variant="ghost"
                        onClick={() =>
                            router.delete(
                                `/admin/newsletter/campaigns/${campaign.id}`,
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Trash2 className="size-4" />
                    </Button>
                </div>
            </div>

            {canSend && (
                <div className="flex flex-wrap items-end gap-2">
                    <div className="grid gap-1">
                        <Label htmlFor={`schedule-${campaign.id}`}>
                            Schedule send
                        </Label>
                        <Input
                            id={`schedule-${campaign.id}`}
                            type="datetime-local"
                            value={scheduledAt}
                            onChange={(e) => setScheduledAt(e.target.value)}
                        />
                    </div>
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={!scheduledAt}
                        onClick={() =>
                            router.post(
                                `/admin/newsletter/campaigns/${campaign.id}/schedule`,
                                { scheduled_at: scheduledAt },
                                { preserveScroll: true },
                            )
                        }
                    >
                        Schedule
                    </Button>
                </div>
            )}
        </li>
    );
}

/** Engagement analytics for the most recent sends. */
function AnalyticsCard({ analytics }: { analytics: Analytics[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Engagement</CardTitle>
                <CardDescription>
                    Opens and clicks for your most recent campaigns.
                </CardDescription>
            </CardHeader>
            <CardContent>
                {analytics.length === 0 ? (
                    <AdminEmptyState
                        title="No engagement data yet"
                        description="Opens and clicks will appear here after your first campaign is sent."
                    />
                ) : (
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-muted-foreground">
                                <th className="py-2 pr-4 font-medium">
                                    Campaign
                                </th>
                                <th className="py-2 pr-4 font-medium">
                                    Recipients
                                </th>
                                <th className="py-2 pr-4 font-medium">Opens</th>
                                <th className="py-2 pr-4 font-medium">
                                    Clicks
                                </th>
                                <th className="py-2 font-medium">Open rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            {analytics.map((row) => (
                                <tr
                                    key={row.subject}
                                    className="border-b last:border-0"
                                >
                                    <td className="py-2 pr-4">{row.subject}</td>
                                    <td className="py-2 pr-4">
                                        {row.recipients}
                                    </td>
                                    <td className="py-2 pr-4">{row.opens}</td>
                                    <td className="py-2 pr-4">{row.clicks}</td>
                                    <td className="py-2">
                                        {row.recipients > 0
                                            ? `${((row.opens / row.recipients) * 100).toFixed(1)}%`
                                            : '—'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </CardContent>
        </Card>
    );
}

/** Colour-coded campaign status pill. */
function StatusBadge({ status }: { status: string }) {
    const variant = status === 'sent' ? 'default' : 'secondary';

    return (
        <Badge variant={variant} className="capitalize">
            {status}
        </Badge>
    );
}

AdminNewsletter.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Newsletter', href: '/admin/newsletter' },
    ],
};
