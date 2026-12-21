import { Head, Link, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';

import ClassPicker, {
    type ClassOption,
    suggestClass,
} from '@/components/class-picker';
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

/** A child profile managed from the member portal. */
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

/** Values captured by the child profile form. */
type ChildForm = {
    first_name: string;
    last_name: string;
    date_of_birth: string;
    class_id: string;
    whatsapp: string;
    notes: string;
};

/** Empty form used when registering a new child. */
const emptyChild: ChildForm = {
    first_name: '',
    last_name: '',
    date_of_birth: '',
    class_id: '',
    whatsapp: '',
    notes: '',
};

/**
 * Register, edit, and remove the children linked to the parent's account.
 */
export default function PortalChildren({
    children,
    classes,
}: {
    children: Child[];
    classes: ClassOption[];
}) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Child | null>(null);

    const form = useForm<ChildForm>(emptyChild);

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

    /** Open the dialog primed with a blank form. */
    function openCreate() {
        setEditing(null);
        form.reset();
        form.clearErrors();
        setOpen(true);
    }

    /** Create or update the child, then close the dialog on success. */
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
            form.patch(`/portal/children/${editing.id}`, options);
        } else {
            form.post('/portal/children', options);
        }
    }

    /** Permanently remove a child profile after confirmation. */
    function remove(child: Child) {
        if (!confirm(`Remove ${child.first_name}? This cannot be undone.`)) {
            return;
        }

        router.delete(`/portal/children/${child.id}`, { preserveScroll: true });
    }

    return (
        <>
            <Head title="My Children" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            My Children
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Register and manage each child under your account.
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="size-4" />
                        Add child
                    </Button>
                </div>

                {children.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            No children registered yet. Click “Add child” to get
                            started.
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2">
                        {children.map((child) => (
                            <Card key={child.id}>
                                <CardHeader>
                                    <CardTitle>
                                        {child.first_name} {child.last_name}
                                    </CardTitle>
                                    <CardDescription>
                                        Ages {child.age_group}
                                        {child.class_name
                                            ? ` · ${child.class_name}`
                                            : ''}
                                        {child.whatsapp
                                            ? ` · WhatsApp ${child.whatsapp}`
                                            : ''}
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="flex items-center justify-between gap-2">
                                    <span className="text-xs text-muted-foreground">
                                        {child.date_of_birth
                                            ? `Born ${child.date_of_birth}`
                                            : 'Date of birth not set'}
                                    </span>
                                    <div className="flex gap-2">
                                        <Button
                                            variant="default"
                                            size="sm"
                                            asChild
                                        >
                                            <Link
                                                href={`/portal/children/${child.id}`}
                                            >
                                                View
                                            </Link>
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => openEdit(child)}
                                        >
                                            <Pencil className="size-4" />
                                            Edit
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => remove(child)}
                                            aria-label={`Remove ${child.first_name}`}
                                        >
                                            <Trash2 className="size-4 text-destructive" />
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>

            {/* Create / edit child dialog */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Edit child' : 'Add a child'}
                        </DialogTitle>
                        <DialogDescription>
                            Details help our team care for your child
                            appropriately.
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
                                    // Suggest the age-matching class whenever the
                                    // date of birth changes.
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
        </>
    );
}

PortalChildren.layout = {
    breadcrumbs: [{ title: 'My Children', href: '/portal/children' }],
};
