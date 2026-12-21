import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2, X } from 'lucide-react';
import { useState } from 'react';

import { Pagination } from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Paginated } from '@/types';

/** A single weekly session within a class schedule. */
type ScheduleSession = { day: string; start_time: string; end_time: string };

/** A class row in the admin list. */
type ClassRow = {
    id: number;
    name: string;
    min_age: number;
    max_age: number;
    teacher_id: number | null;
    teacher_name: string | null;
    schedule: ScheduleSession[];
    capacity: number;
    is_active: boolean;
    children_count: number;
};

/** A staff or administrator that may lead a class. */
type Teacher = { id: number; name: string };

/** Values captured by the class form. */
type ClassForm = {
    name: string;
    min_age: string;
    max_age: string;
    teacher_id: string;
    capacity: string;
    is_active: boolean;
    schedule: ScheduleSession[];
};

/** Props supplied by the admin class controller. */
type PageProps = {
    classes: Paginated<ClassRow>;
    teachers: Teacher[];
    days: string[];
    errors: {
        name?: string;
        min_age?: string;
        max_age?: string;
        teacher_id?: string;
        capacity?: string;
    };
};

/** Blank class form used when creating. */
const emptyClass: ClassForm = {
    name: '',
    min_age: '5',
    max_age: '8',
    teacher_id: 'none',
    capacity: '20',
    is_active: true,
    schedule: [],
};

/** Manage classes, their age ranges, teachers, and schedules. */
export default function AdminClasses() {
    const { classes, teachers, days, errors } = usePage<PageProps>().props;

    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<ClassRow | null>(null);

    const form = useForm<ClassForm>(emptyClass);

    /** Open the dialog primed with a blank class. */
    function openCreate() {
        setEditing(null);
        form.setData({ ...emptyClass });
        form.clearErrors();
        setOpen(true);
    }

    /** Open the dialog primed with an existing class. */
    function openEdit(row: ClassRow) {
        setEditing(row);
        form.setData({
            name: row.name,
            min_age: String(row.min_age),
            max_age: String(row.max_age),
            teacher_id: row.teacher_id ? String(row.teacher_id) : 'none',
            capacity: String(row.capacity),
            is_active: row.is_active,
            schedule: row.schedule,
        });
        form.clearErrors();
        setOpen(true);
    }

    /** Add an empty schedule session. */
    function addSession() {
        form.setData('schedule', [
            ...form.data.schedule,
            { day: 'sunday', start_time: '09:00', end_time: '10:00' },
        ]);
    }

    /** Update one field of a schedule session. */
    function updateSession(
        index: number,
        field: keyof ScheduleSession,
        value: string,
    ) {
        const schedule = form.data.schedule.map((session, i) =>
            i === index ? { ...session, [field]: value } : session,
        );
        form.setData('schedule', schedule);
    }

    /** Remove a schedule session. */
    function removeSession(index: number) {
        form.setData(
            'schedule',
            form.data.schedule.filter((_, i) => i !== index),
        );
    }

    /** Create or update the class, closing the dialog on success. */
    function submit(event: React.FormEvent) {
        event.preventDefault();

        // Translate the "none" sentinel back into a null teacher reference.
        form.transform((data) => ({
            ...data,
            teacher_id: data.teacher_id === 'none' ? null : data.teacher_id,
        }));

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        };

        if (editing) {
            form.patch(`/admin/classes/${editing.id}`, options);
        } else {
            form.post('/admin/classes', options);
        }
    }

    /** Delete a class after confirmation. */
    function remove(row: ClassRow) {
        if (!confirm(`Delete the class “${row.name}”?`)) {
            return;
        }

        router.delete(`/admin/classes/${row.id}`, { preserveScroll: true });
    }

    return (
        <>
            <Head title="Classes" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Classes
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Group children by age range, teacher, and schedule.
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="size-4" />
                        New class
                    </Button>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>{classes.total} classes</CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-left text-muted-foreground">
                                    <th className="py-2 pr-4 font-medium">
                                        Name
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Ages
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Teacher
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Schedule
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Enrolment
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Status
                                    </th>
                                    <th className="py-2 font-medium">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {classes.data.map((row) => (
                                    <tr
                                        key={row.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="py-3 pr-4 font-medium">
                                            {row.name}
                                        </td>
                                        <td className="py-3 pr-4">
                                            {row.min_age}–{row.max_age}
                                        </td>
                                        <td className="py-3 pr-4">
                                            {row.teacher_name ?? '—'}
                                        </td>
                                        <td className="py-3 pr-4">
                                            {row.schedule.length === 0
                                                ? '—'
                                                : row.schedule
                                                      .map(
                                                          (session) =>
                                                              `${session.day.slice(0, 3)} ${session.start_time}`,
                                                      )
                                                      .join(', ')}
                                        </td>
                                        <td className="py-3 pr-4">
                                            {row.children_count}/{row.capacity}
                                        </td>
                                        <td className="py-3 pr-4">
                                            <Badge
                                                variant={
                                                    row.is_active
                                                        ? 'default'
                                                        : 'secondary'
                                                }
                                            >
                                                {row.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </Badge>
                                        </td>
                                        <td className="py-3 text-right">
                                            <div className="flex justify-end gap-2">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        openEdit(row)
                                                    }
                                                >
                                                    <Pencil className="size-4" />
                                                    Edit
                                                </Button>
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() => remove(row)}
                                                    aria-label={`Delete ${row.name}`}
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {classes.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="py-6 text-center text-muted-foreground"
                                        >
                                            No classes yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>

                <Pagination paginator={classes} />
            </div>

            {/* Create / edit class dialog */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Edit class' : 'New class'}
                        </DialogTitle>
                        <DialogDescription>
                            Active classes cannot share an overlapping age
                            range.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="class-name">Name *</Label>
                            <Input
                                id="class-name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                required
                            />
                            {(form.errors.name || errors.name) && (
                                <p className="text-sm text-destructive">
                                    {form.errors.name ?? errors.name}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="grid gap-2">
                                <Label htmlFor="min_age">Min age *</Label>
                                <Input
                                    id="min_age"
                                    type="number"
                                    min={5}
                                    max={16}
                                    value={form.data.min_age}
                                    onChange={(e) =>
                                        form.setData('min_age', e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="max_age">Max age *</Label>
                                <Input
                                    id="max_age"
                                    type="number"
                                    min={5}
                                    max={16}
                                    value={form.data.max_age}
                                    onChange={(e) =>
                                        form.setData('max_age', e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="capacity">Capacity *</Label>
                                <Input
                                    id="capacity"
                                    type="number"
                                    min={1}
                                    value={form.data.capacity}
                                    onChange={(e) =>
                                        form.setData('capacity', e.target.value)
                                    }
                                    required
                                />
                            </div>
                        </div>

                        {(form.errors.min_age ||
                            form.errors.max_age ||
                            form.errors.capacity ||
                            errors.min_age ||
                            errors.capacity) && (
                            <p className="text-sm text-destructive">
                                {form.errors.min_age ??
                                    form.errors.max_age ??
                                    form.errors.capacity ??
                                    errors.min_age ??
                                    errors.capacity}
                            </p>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="teacher_id">Teacher</Label>
                            <Select
                                value={form.data.teacher_id}
                                onValueChange={(value) =>
                                    form.setData('teacher_id', value)
                                }
                            >
                                <SelectTrigger id="teacher_id">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">
                                        Unassigned
                                    </SelectItem>
                                    {teachers.map((teacher) => (
                                        <SelectItem
                                            key={teacher.id}
                                            value={String(teacher.id)}
                                        >
                                            {teacher.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {(form.errors.teacher_id || errors.teacher_id) && (
                                <p className="text-sm text-destructive">
                                    {form.errors.teacher_id ??
                                        errors.teacher_id}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <div className="flex items-center justify-between">
                                <Label>Schedule</Label>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={addSession}
                                >
                                    <Plus className="size-4" />
                                    Add session
                                </Button>
                            </div>

                            {form.data.schedule.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    No sessions yet.
                                </p>
                            )}

                            {form.data.schedule.map((session, index) => (
                                <div
                                    key={index}
                                    className="grid grid-cols-[1fr_auto_auto_auto] items-end gap-2"
                                >
                                    <div className="grid gap-1">
                                        <Label
                                            htmlFor={`day-${index}`}
                                            className="text-xs"
                                        >
                                            Day
                                        </Label>
                                        <Select
                                            value={session.day}
                                            onValueChange={(value) =>
                                                updateSession(
                                                    index,
                                                    'day',
                                                    value,
                                                )
                                            }
                                        >
                                            <SelectTrigger id={`day-${index}`}>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {days.map((day) => (
                                                    <SelectItem
                                                        key={day}
                                                        value={day}
                                                    >
                                                        {day
                                                            .charAt(0)
                                                            .toUpperCase() +
                                                            day.slice(1)}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="grid gap-1">
                                        <Label
                                            htmlFor={`start-${index}`}
                                            className="text-xs"
                                        >
                                            Start
                                        </Label>
                                        <Input
                                            id={`start-${index}`}
                                            type="time"
                                            value={session.start_time}
                                            onChange={(e) =>
                                                updateSession(
                                                    index,
                                                    'start_time',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1">
                                        <Label
                                            htmlFor={`end-${index}`}
                                            className="text-xs"
                                        >
                                            End
                                        </Label>
                                        <Input
                                            id={`end-${index}`}
                                            type="time"
                                            value={session.end_time}
                                            onChange={(e) =>
                                                updateSession(
                                                    index,
                                                    'end_time',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => removeSession(index)}
                                        aria-label={`Remove session ${index + 1}`}
                                    >
                                        <X className="size-4" />
                                    </Button>
                                </div>
                            ))}
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="is_active"
                                checked={form.data.is_active}
                                onCheckedChange={(value) =>
                                    form.setData('is_active', value === true)
                                }
                            />
                            <Label
                                htmlFor="is_active"
                                className="text-sm font-normal"
                            >
                                Class is active
                            </Label>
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
                                {editing ? 'Save changes' : 'Create class'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

AdminClasses.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Classes', href: '/admin/classes' },
    ],
};
