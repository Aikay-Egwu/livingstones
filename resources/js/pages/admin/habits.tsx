import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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

/** A habit row with the classes it is assigned to. */
type HabitRow = {
    id: number;
    name: string;
    description: string | null;
    sort_order: number;
    class_ids: number[];
    class_names: string[];
};

/** A class that a habit can be assigned to. */
type ClassOption = { id: number; name: string };

/** Values captured by the habit form. */
type HabitForm = {
    name: string;
    description: string;
    sort_order: string;
    class_ids: number[];
};

/** Props supplied by the admin habit controller. */
type PageProps = {
    habits: HabitRow[];
    classes: ClassOption[];
};

/** Blank habit form used when creating. */
const emptyHabit: HabitForm = {
    name: '',
    description: '',
    sort_order: '0',
    class_ids: [],
};

/** Manage the habits (daily tasks) assigned to classes. */
export default function AdminHabits() {
    const { habits, classes } = usePage<PageProps>().props;

    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<HabitRow | null>(null);

    const form = useForm<HabitForm>(emptyHabit);

    /** Open the dialog primed with a blank habit. */
    function openCreate() {
        setEditing(null);
        form.setData({ ...emptyHabit });
        form.clearErrors();
        setOpen(true);
    }

    /** Open the dialog primed with an existing habit. */
    function openEdit(row: HabitRow) {
        setEditing(row);
        form.setData({
            name: row.name,
            description: row.description ?? '',
            sort_order: String(row.sort_order),
            class_ids: row.class_ids,
        });
        form.clearErrors();
        setOpen(true);
    }

    /** Add or remove a class from the selected set. */
    function toggleClass(id: number, checked: boolean) {
        const next = checked
            ? [...form.data.class_ids, id]
            : form.data.class_ids.filter((classId) => classId !== id);
        form.setData('class_ids', next);
    }

    /** Create or update the habit, closing the dialog on success. */
    function submit(event: React.FormEvent) {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        };

        if (editing) {
            form.patch(`/admin/habits/${editing.id}`, options);
        } else {
            form.post('/admin/habits', options);
        }
    }

    /** Delete a habit after confirmation. */
    function remove(row: HabitRow) {
        if (!confirm(`Delete the “${row.name}” habit?`)) {
            return;
        }

        router.delete(`/admin/habits/${row.id}`, { preserveScroll: true });
    }

    return (
        <>
            <Head title="Habits" />

            <div className="flex flex-col gap-6 p-4">
                <HabitsHeader onCreate={openCreate} />

                <HabitsTable
                    habits={habits}
                    onEdit={openEdit}
                    onRemove={remove}
                />
            </div>

            {/* Create / edit habit dialog */}
            <HabitDialog
                open={open}
                editing={editing}
                classes={classes}
                form={form}
                onOpenChange={setOpen}
                onSubmit={submit}
                onToggleClass={toggleClass}
            />
        </>
    );
}

/** Page heading and the "New habit" action. */
function HabitsHeader({ onCreate }: { onCreate: () => void }) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight">
                    Habits
                </h1>
                <p className="text-sm text-muted-foreground">
                    Daily tasks students tick off, assigned to classes.
                </p>
            </div>
            <Button onClick={onCreate}>
                <Plus className="size-4" />
                New habit
            </Button>
        </div>
    );
}

/** Habit table listing every habit with edit and delete actions. */
function HabitsTable({
    habits,
    onEdit,
    onRemove,
}: {
    habits: HabitRow[];
    onEdit: (row: HabitRow) => void;
    onRemove: (row: HabitRow) => void;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{habits.length} habits</CardTitle>
            </CardHeader>
            <CardContent className="overflow-x-auto">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b text-left text-muted-foreground">
                            <th className="py-2 pr-4 font-medium">
                                Habit
                            </th>
                            <th className="py-2 pr-4 font-medium">
                                Classes
                            </th>
                            <th className="py-2 pr-4 font-medium">
                                Order
                            </th>
                            <th className="py-2 font-medium">
                                <span className="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {habits.map((row) => (
                            <tr
                                key={row.id}
                                className="border-b last:border-0"
                            >
                                <td className="py-3 pr-4">
                                    <div className="font-medium">
                                        {row.name}
                                    </div>
                                    {row.description && (
                                        <div className="text-xs text-muted-foreground">
                                            {row.description}
                                        </div>
                                    )}
                                </td>
                                <td className="py-3 pr-4">
                                    {row.class_names.length === 0 ? (
                                        <span className="text-muted-foreground">
                                            Unassigned
                                        </span>
                                    ) : (
                                        <div className="flex flex-wrap gap-1">
                                            {row.class_names.map(
                                                (name) => (
                                                    <Badge
                                                        key={name}
                                                        variant="secondary"
                                                    >
                                                        {name}
                                                    </Badge>
                                                ),
                                            )}
                                        </div>
                                    )}
                                </td>
                                <td className="py-3 pr-4">
                                    {row.sort_order}
                                </td>
                                <td className="py-3 text-right">
                                    <div className="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => onEdit(row)}
                                        >
                                            <Pencil className="size-4" />
                                            Edit
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => onRemove(row)}
                                            aria-label={`Delete ${row.name}`}
                                        >
                                            <Trash2 className="size-4 text-destructive" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        ))}
                        {habits.length === 0 && (
                            <tr>
                                <td
                                    colSpan={4}
                                    className="py-6 text-center text-muted-foreground"
                                >
                                    No habits yet.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </CardContent>
        </Card>
    );
}

/** Create / edit habit dialog with the habit form and class assignment. */
function HabitDialog({
    open,
    editing,
    classes,
    form,
    onOpenChange,
    onSubmit,
    onToggleClass,
}: {
    open: boolean;
    editing: HabitRow | null;
    classes: ClassOption[];
    form: ReturnType<typeof useForm<HabitForm>>;
    onOpenChange: (open: boolean) => void;
    onSubmit: (event: React.FormEvent) => void;
    onToggleClass: (id: number, checked: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {editing ? 'Edit habit' : 'New habit'}
                    </DialogTitle>
                    <DialogDescription>
                        Assign the habit to the classes that should see it.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={onSubmit} className="space-y-4">
                    <div className="grid gap-2">
                        <Label htmlFor="habit-name">Name *</Label>
                        <Input
                            id="habit-name"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            required
                        />
                        {form.errors.name && (
                            <p className="text-sm text-destructive">
                                {form.errors.name}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="habit-description">
                            Description
                        </Label>
                        <textarea
                            id="habit-description"
                            rows={2}
                            value={form.data.description}
                            onChange={(e) =>
                                form.setData(
                                    'description',
                                    e.target.value,
                                )
                            }
                            className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="habit-order">Sort order</Label>
                        <Input
                            id="habit-order"
                            type="number"
                            min={0}
                            value={form.data.sort_order}
                            onChange={(e) =>
                                form.setData('sort_order', e.target.value)
                            }
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label>Classes</Label>
                        {classes.length === 0 && (
                            <p className="text-xs text-muted-foreground">
                                No classes have been created yet.
                            </p>
                        )}
                        {classes.map((option) => (
                            <label
                                key={option.id}
                                className="flex items-center gap-2 text-sm"
                            >
                                <Checkbox
                                    checked={form.data.class_ids.includes(
                                        option.id,
                                    )}
                                    onCheckedChange={(value) =>
                                        onToggleClass(
                                            option.id,
                                            value === true,
                                        )
                                    }
                                />
                                {option.name}
                            </label>
                        ))}
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {editing ? 'Save changes' : 'Create habit'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

AdminHabits.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Habits', href: '/admin/habits' },
    ],
};
