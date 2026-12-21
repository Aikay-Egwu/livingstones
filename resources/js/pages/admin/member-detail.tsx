import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRightLeft,
    Ban,
    Pencil,
    Plus,
    RotateCcw,
    ShieldX,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';

import ClassPicker, {
    type ClassOption,
    suggestClass,
} from '@/components/class-picker';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** A child profile belonging to the member. */
type Child = {
    id: number;
    first_name: string;
    last_name: string;
    age_group: string;
    date_of_birth: string | null;
    class_id: number | null;
    class_name: string | null;
    whatsapp: string | null;
    notes: string | null;
};

/** The member whose family is being managed. */
type Member = {
    id: number;
    name: string;
    email: string;
    role: 'parent' | 'staff' | 'admin';
    location: string | null;
    whatsapp: string | null;
    is_suspended: boolean;
    suspended_until: string | null;
    is_deactivated: boolean;
    can_moderate: boolean;
};

/** A recorded change on the member or one of their children. */
type Activity = {
    action: string;
    subject: string;
    actor: string;
    at: string;
};

/** A moderation decision in the account's history. */
type ModerationEntry = {
    id: number;
    action: 'suspend' | 'close' | 'reinstate';
    action_label: string;
    reason: string | null;
    ends_at: string | null;
    actor: string;
    at: string;
};

/** Values captured by the child form. */
type ChildForm = {
    first_name: string;
    last_name: string;
    date_of_birth: string;
    class_id: string;
    whatsapp: string;
    notes: string;
};

const emptyChild: ChildForm = {
    first_name: '',
    last_name: '',
    date_of_birth: '',
    class_id: '',
    whatsapp: '',
    notes: '',
};

/** Friendly labels for the audit actions shown in the activity list. */
const ACTIVITY_LABELS: Record<string, string> = {
    created: 'Created',
    updated: 'Updated',
    deleted: 'Removed',
    'class.assigned': 'Class assigned',
    'class.transitioned': 'Class changed',
};

/**
 * Staff view of a single member: manage their children and review change history.
 */
export default function AdminMemberDetail({
    member,
    children,
    classes,
    activities,
    moderationHistory,
}: {
    member: Member;
    children: Child[];
    classes: ClassOption[];
    activities: Activity[];
    moderationHistory: ModerationEntry[];
}) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Child | null>(null);
    const [moving, setMoving] = useState<Child | null>(null);
    const [moderating, setModerating] = useState<'suspend' | 'close' | null>(
        null,
    );

    const form = useForm<ChildForm>(emptyChild);
    const moveForm = useForm<{ class_id: string }>({ class_id: '' });
    const suspendForm = useForm({ reason: '', duration_days: '7' });
    const closeForm = useForm({ reason: '' });

    /** Open the dialog primed with an existing child's details. */
    function openEdit(child: Child) {
        setEditing(child);
        form.setData({
            first_name: child.first_name,
            last_name: child.last_name,
            date_of_birth: child.date_of_birth ?? '',
            class_id: child.class_id ? String(child.class_id) : '',
            whatsapp: child.whatsapp ?? '',
            notes: child.notes ?? '',
        });
        setOpen(true);
    }

    /** Open the dialog with a blank form. */
    function openCreate() {
        setEditing(null);
        form.reset();
        form.clearErrors();
        setOpen(true);
    }

    /** Create or update a child, then close the dialog on success. */
    function submit(event: React.FormEvent) {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        };

        if (editing) {
            form.patch(
                `/admin/members/${member.id}/children/${editing.id}`,
                options,
            );
        } else {
            form.post(`/admin/members/${member.id}/children`, options);
        }
    }

    /** Remove a child after confirmation. */
    function remove(child: Child) {
        if (!confirm(`Remove ${child.first_name}? This cannot be undone.`)) {
            return;
        }

        router.delete(`/admin/members/${member.id}/children/${child.id}`, {
            preserveScroll: true,
        });
    }

    /** Open the move dialog primed with the child's current class. */
    function openMove(child: Child) {
        setMoving(child);
        moveForm.setData({
            class_id: child.class_id ? String(child.class_id) : '',
        });
        moveForm.clearErrors();
    }

    /** Reassign the child's class, then close the dialog on success. */
    function submitMove(event: React.FormEvent) {
        event.preventDefault();

        if (!moving) {
            return;
        }

        moveForm.post(
            `/admin/members/${member.id}/children/${moving.id}/class`,
            {
                preserveScroll: true,
                onSuccess: () => setMoving(null),
            },
        );
    }

    /** Suspend the account for the chosen duration. */
    function submitSuspend(event: React.FormEvent) {
        event.preventDefault();
        suspendForm.post(`/admin/members/${member.id}/suspend`, {
            preserveScroll: true,
            onSuccess: () => {
                setModerating(null);
                suspendForm.reset();
            },
        });
    }

    /** Close the account after confirming the reason. */
    function submitClose(event: React.FormEvent) {
        event.preventDefault();
        closeForm.post(`/admin/members/${member.id}/close`, {
            preserveScroll: true,
            onSuccess: () => {
                setModerating(null);
                closeForm.reset();
            },
        });
    }

    /** Lift any suspension or closure. */
    function reinstate() {
        if (!confirm(`Reinstate ${member.name}?`)) {
            return;
        }

        router.post(
            `/admin/members/${member.id}/reinstate`,
            {},
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title={member.name} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-col gap-2">
                    <Link
                        href="/admin/members"
                        className="inline-flex w-fit items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to members
                    </Link>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {member.name}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                {member.email}
                                {member.location ? ` · ${member.location}` : ''}
                                {member.whatsapp
                                    ? ` · WhatsApp ${member.whatsapp}`
                                    : ''}
                            </p>
                        </div>
                        <Button onClick={openCreate}>
                            <Plus className="size-4" />
                            Add child
                        </Button>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="space-y-4 lg:col-span-2">
                        <h2 className="text-lg font-medium">
                            Children ({children.length})
                        </h2>

                        {children.length === 0 ? (
                            <Card>
                                <CardContent className="py-10 text-center text-sm text-muted-foreground">
                                    No children registered for this member.
                                </CardContent>
                            </Card>
                        ) : (
                            <div className="grid gap-4 sm:grid-cols-2">
                                {children.map((child) => (
                                    <Card key={child.id}>
                                        <CardHeader>
                                            <CardTitle>
                                                {child.first_name}{' '}
                                                {child.last_name}
                                            </CardTitle>
                                            <CardDescription>
                                                Ages {child.age_group}
                                                {child.class_name
                                                    ? ` · ${child.class_name}`
                                                    : ''}
                                                {child.date_of_birth
                                                    ? ` · Born ${child.date_of_birth}`
                                                    : ''}
                                            </CardDescription>
                                        </CardHeader>
                                        <CardContent className="flex justify-end gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() => openEdit(child)}
                                            >
                                                <Pencil className="size-4" />
                                                Edit
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() => openMove(child)}
                                            >
                                                <ArrowRightLeft className="size-4" />
                                                Move
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => remove(child)}
                                                aria-label={`Remove ${child.first_name}`}
                                            >
                                                <Trash2 className="size-4 text-destructive" />
                                            </Button>
                                        </CardContent>
                                    </Card>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="space-y-4">
                        {(member.can_moderate ||
                            member.is_suspended ||
                            member.is_deactivated) && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Account status
                                    </CardTitle>
                                    <CardDescription>
                                        {member.is_deactivated
                                            ? 'This account is closed.'
                                            : member.is_suspended
                                              ? `Suspended until ${member.suspended_until ?? '—'}.`
                                              : 'This account is active.'}
                                    </CardDescription>
                                </CardHeader>
                                {member.can_moderate && (
                                    <CardContent className="flex flex-wrap gap-2">
                                        {!member.is_suspended &&
                                            !member.is_deactivated && (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        setModerating('suspend')
                                                    }
                                                >
                                                    <Ban className="size-4" />
                                                    Suspend
                                                </Button>
                                            )}
                                        {!member.is_deactivated && (
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    setModerating('close')
                                                }
                                            >
                                                <ShieldX className="size-4 text-destructive" />
                                                Close account
                                            </Button>
                                        )}
                                        {(member.is_suspended ||
                                            member.is_deactivated) && (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={reinstate}
                                            >
                                                <RotateCcw className="size-4" />
                                                Reinstate
                                            </Button>
                                        )}
                                    </CardContent>
                                )}
                            </Card>
                        )}

                        {moderationHistory.length > 0 && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Moderation history
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="p-0">
                                    <ul className="divide-y">
                                        {moderationHistory.map((entry) => (
                                            <li
                                                key={entry.id}
                                                className="space-y-1 p-3 text-sm"
                                            >
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="font-medium">
                                                        {entry.action_label}
                                                    </span>
                                                    <span className="text-xs text-muted-foreground">
                                                        {entry.at}
                                                    </span>
                                                </div>
                                                {entry.reason && (
                                                    <p className="text-xs text-muted-foreground">
                                                        {entry.reason}
                                                    </p>
                                                )}
                                                <p className="text-xs text-muted-foreground">
                                                    {entry.actor}
                                                    {entry.ends_at
                                                        ? ` · until ${entry.ends_at}`
                                                        : ''}
                                                </p>
                                            </li>
                                        ))}
                                    </ul>
                                </CardContent>
                            </Card>
                        )}

                        <h2 className="text-lg font-medium">Recent activity</h2>
                        <Card>
                            <CardContent className="p-0">
                                {activities.length === 0 ? (
                                    <p className="p-4 text-sm text-muted-foreground">
                                        No changes recorded yet.
                                    </p>
                                ) : (
                                    <ul className="divide-y">
                                        {activities.map((activity, index) => (
                                            <li
                                                key={index}
                                                className="space-y-1 p-3 text-sm"
                                            >
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="font-medium">
                                                        {ACTIVITY_LABELS[
                                                            activity.action
                                                        ] ?? activity.action}
                                                    </span>
                                                    <Badge variant="secondary">
                                                        {activity.subject}
                                                    </Badge>
                                                </div>
                                                <p className="text-xs text-muted-foreground">
                                                    {activity.actor} ·{' '}
                                                    {activity.at}
                                                </p>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>

            {/* Create / edit child dialog */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Edit child' : 'Add a child'}
                        </DialogTitle>
                        <DialogDescription>
                            This profile is added under {member.name}&apos;s
                            account.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="first_name">First name *</Label>
                                <Input
                                    id="first_name"
                                    value={form.data.first_name}
                                    onChange={(e) =>
                                        form.setData(
                                            'first_name',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                {form.errors.first_name && (
                                    <p className="text-sm text-destructive">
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
                                    required
                                />
                                {form.errors.last_name && (
                                    <p className="text-sm text-destructive">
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
                                onChange={(e) => {
                                    const value = e.target.value;
                                    form.setData('date_of_birth', value);
                                    // Pre-fill the age-matching class; staff can
                                    // still override it below.
                                    const suggested = suggestClass(
                                        classes,
                                        value,
                                    );
                                    form.setData(
                                        'class_id',
                                        suggested ? String(suggested.id) : '',
                                    );
                                }}
                                required
                            />
                            <p className="text-xs text-muted-foreground">
                                The age group is assigned automatically.
                                Children must be 5 to 16 years old.
                            </p>
                            {form.errors.date_of_birth && (
                                <p className="text-sm text-destructive">
                                    {form.errors.date_of_birth}
                                </p>
                            )}
                        </div>

                        <ClassPicker
                            classes={classes}
                            dateOfBirth={form.data.date_of_birth}
                            value={form.data.class_id}
                            onChange={(value) =>
                                form.setData('class_id', value)
                            }
                            error={form.errors.class_id}
                            allowOverride
                        />

                        <div className="grid gap-2">
                            <Label htmlFor="whatsapp">Child WhatsApp</Label>
                            <Input
                                id="whatsapp"
                                type="tel"
                                value={form.data.whatsapp}
                                onChange={(e) =>
                                    form.setData('whatsapp', e.target.value)
                                }
                            />
                            {form.errors.whatsapp && (
                                <p className="text-sm text-destructive">
                                    {form.errors.whatsapp}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="notes">Notes</Label>
                            <textarea
                                id="notes"
                                rows={3}
                                value={form.data.notes}
                                onChange={(e) =>
                                    form.setData('notes', e.target.value)
                                }
                                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpen(false)}
                            >
                                Cancel
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {editing ? 'Save changes' : 'Add child'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Move class dialog */}
            <Dialog
                open={moving !== null}
                onOpenChange={(value) => !value && setMoving(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            Move {moving?.first_name} to another class
                        </DialogTitle>
                        <DialogDescription>
                            {moving?.class_name
                                ? `Currently in ${moving.class_name}.`
                                : 'Not currently assigned to a class.'}{' '}
                            The parent is notified of the change.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submitMove} className="space-y-4">
                        <ClassPicker
                            classes={classes}
                            dateOfBirth={moving?.date_of_birth ?? ''}
                            value={moveForm.data.class_id}
                            onChange={(value) =>
                                moveForm.setData('class_id', value)
                            }
                            error={moveForm.errors.class_id}
                            allowOverride
                        />

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setMoving(null)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={moveForm.processing}
                            >
                                Move child
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Suspend account dialog */}
            <Dialog
                open={moderating === 'suspend'}
                onOpenChange={(value) => !value && setModerating(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Suspend {member.name}</DialogTitle>
                        <DialogDescription>
                            The member is signed out and blocked until the
                            suspension expires.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submitSuspend} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="suspend-reason">Reason *</Label>
                            <textarea
                                id="suspend-reason"
                                rows={3}
                                value={suspendForm.data.reason}
                                onChange={(e) =>
                                    suspendForm.setData(
                                        'reason',
                                        e.target.value,
                                    )
                                }
                                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                required
                            />
                            {suspendForm.errors.reason && (
                                <p className="text-sm text-destructive">
                                    {suspendForm.errors.reason}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="suspend-duration">
                                Duration (days) *
                            </Label>
                            <Input
                                id="suspend-duration"
                                type="number"
                                min={1}
                                max={365}
                                value={suspendForm.data.duration_days}
                                onChange={(e) =>
                                    suspendForm.setData(
                                        'duration_days',
                                        e.target.value,
                                    )
                                }
                                required
                            />
                            {suspendForm.errors.duration_days && (
                                <p className="text-sm text-destructive">
                                    {suspendForm.errors.duration_days}
                                </p>
                            )}
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setModerating(null)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={suspendForm.processing}
                            >
                                Suspend account
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Close account dialog */}
            <Dialog
                open={moderating === 'close'}
                onOpenChange={(value) => !value && setModerating(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            Close {member.name}&apos;s account
                        </DialogTitle>
                        <DialogDescription>
                            The account is deactivated and cannot sign in. Data
                            is retained per policy.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submitClose} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="close-reason">Reason *</Label>
                            <textarea
                                id="close-reason"
                                rows={3}
                                value={closeForm.data.reason}
                                onChange={(e) =>
                                    closeForm.setData('reason', e.target.value)
                                }
                                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                required
                            />
                            {closeForm.errors.reason && (
                                <p className="text-sm text-destructive">
                                    {closeForm.errors.reason}
                                </p>
                            )}
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setModerating(null)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={closeForm.processing}
                            >
                                Close account
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

AdminMemberDetail.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Members', href: '/admin/members' },
    ],
};
