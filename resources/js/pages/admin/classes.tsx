import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2, X } from 'lucide-react';
import { useState } from 'react';

import { Pagination } from '@/components/admin/pagination';
import { Badge } from '@/components/admin/badge';
import { AdminPageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/admin/card';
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
    fees: string;
    whatsapp_group: string | null;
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
    fees: string;
    whatsapp_group: string;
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
        fees?: string;
        whatsapp_group?: string;
        teacher_id?: string;
        capacity?: string;
    };
};

/** Blank class form used when creating. */
const emptyClass: ClassForm = {
    name: '',
    min_age: '5',
    max_age: '8',
    fees: '',
    whatsapp_group: '',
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
            fees: row.fees,
            whatsapp_group: row.whatsapp_group ?? '',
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

            <div className="admin-page">
                <ClassesHeader onCreate={openCreate} />

                <ClassListCard
                    classes={classes}
                    onEdit={openEdit}
                    onDelete={remove}
                />
            </div>

            {/* Create / edit class dialog */}
            <ClassFormDialog
                open={open}
                onOpenChange={setOpen}
                editing={editing}
                teachers={teachers}
                days={days}
                errors={errors}
                form={form}
                onSubmit={submit}
                onAddSession={addSession}
                onUpdateSession={updateSession}
                onRemoveSession={removeSession}
            />
        </>
    );
}

/** Page heading with the "New class" action. */
function ClassesHeader({ onCreate }: { onCreate: () => void }) {
    return (
        <AdminPageHeader
            title="Classes"
            description="Group children by age range, teacher, schedule, and monthly fee."
            actions={
                <Button onClick={onCreate}>
                    <Plus className="size-4" />
                    New class
                </Button>
            }
        />
    );
}

/** Summary card listing classes with their schedules and enrolment. */
function ClassListCard({
    classes,
    onEdit,
    onDelete,
}: {
    classes: Paginated<ClassRow>;
    onEdit: (row: ClassRow) => void;
    onDelete: (row: ClassRow) => void;
}) {
    return (
        <>
            <Card>
                <CardHeader>
                    <CardTitle>{classes.total} classes</CardTitle>
                </CardHeader>
                <CardContent className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left text-muted-foreground">
                                <th className="py-2 pr-4 font-medium">Name</th>
                                <th className="py-2 pr-4 font-medium">Ages</th>
                                <th className="py-2 pr-4 font-medium">
                                    Monthly fee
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
                                <ClassTableRow
                                    key={row.id}
                                    row={row}
                                    onEdit={onEdit}
                                    onDelete={onDelete}
                                />
                            ))}
                            {classes.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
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
        </>
    );
}

/** A single class row with its edit and delete actions. */
function ClassTableRow({
    row,
    onEdit,
    onDelete,
}: {
    row: ClassRow;
    onEdit: (row: ClassRow) => void;
    onDelete: (row: ClassRow) => void;
}) {
    return (
        <tr className="border-b last:border-0">
            <td className="py-3 pr-4 font-medium">{row.name}</td>
            <td className="py-3 pr-4">
                {row.min_age}–{row.max_age}
            </td>
            <td className="py-3 pr-4">£{row.fees}</td>
            <td className="py-3 pr-4">{row.teacher_name ?? '—'}</td>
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
                <Badge variant={row.is_active ? 'default' : 'secondary'}>
                    {row.is_active ? 'Active' : 'Inactive'}
                </Badge>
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
                        onClick={() => onDelete(row)}
                        aria-label={`Delete ${row.name}`}
                    >
                        <Trash2 className="size-4 text-destructive" />
                    </Button>
                </div>
            </td>
        </tr>
    );
}

/** Inertia form controller for the class form. */
type ClassFormController = ReturnType<typeof useForm<ClassForm>>;

/** Shared form bindings passed to the class form field groups. */
type ClassFieldProps = {
    data: ClassFormController['data'];
    errors: ClassFormController['errors'];
    setData: ClassFormController['setData'];
};

/** Props for the class basic info field group. */
type ClassBasicFieldsProps = ClassFieldProps & {
    pageErrors: PageProps['errors'];
};

/** Name, age range, capacity, and monthly fee inputs for the class form. */
function ClassBasicFields({
    data,
    errors,
    setData,
    pageErrors,
}: ClassBasicFieldsProps) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="class-name">Name *</Label>
                <Input
                    id="class-name"
                    value={data.name}
                    onChange={(e) => setData('name', e.target.value)}
                    required
                />
                {(errors.name || pageErrors.name) && (
                    <p className="text-sm text-destructive">
                        {errors.name ?? pageErrors.name}
                    </p>
                )}
            </div>

            <div className="grid gap-4 sm:grid-cols-3">
                <div className="grid gap-2">
                    <Label htmlFor="min_age">Min age *</Label>
                    <Input
                        id="min_age"
                        type="number"
                        min={3}
                        max={16}
                        value={data.min_age}
                        onChange={(e) => setData('min_age', e.target.value)}
                        required
                    />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="max_age">Max age *</Label>
                    <Input
                        id="max_age"
                        type="number"
                        min={3}
                        max={16}
                        value={data.max_age}
                        onChange={(e) => setData('max_age', e.target.value)}
                        required
                    />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="capacity">Capacity *</Label>
                    <Input
                        id="capacity"
                        type="number"
                        min={1}
                        value={data.capacity}
                        onChange={(e) => setData('capacity', e.target.value)}
                        required
                    />
                </div>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="fees">Monthly fee (£) *</Label>
                <Input
                    id="fees"
                    type="number"
                    min="0"
                    max="999999.99"
                    step="0.01"
                    value={data.fees}
                    onChange={(e) => setData('fees', e.target.value)}
                    required
                />
                {(errors.fees || pageErrors.fees) && (
                    <p className="text-sm text-destructive">
                        {errors.fees ?? pageErrors.fees}
                    </p>
                )}
            </div>

            <div className="grid gap-2">
                <Label htmlFor="whatsapp_group">WhatsApp group link</Label>
                <Input
                    id="whatsapp_group"
                    type="url"
                    maxLength={2048}
                    placeholder="https://chat.whatsapp.com/..."
                    value={data.whatsapp_group}
                    onChange={(e) => setData('whatsapp_group', e.target.value)}
                />
                <p className="text-xs text-muted-foreground">
                    Optional. Parents can open this link from their child’s class details.
                </p>
                {(errors.whatsapp_group || pageErrors.whatsapp_group) && (
                    <p className="text-sm text-destructive">
                        {errors.whatsapp_group ?? pageErrors.whatsapp_group}
                    </p>
                )}
            </div>

            {(errors.min_age ||
                errors.max_age ||
                errors.capacity ||
                pageErrors.min_age ||
                pageErrors.max_age ||
                pageErrors.capacity) && (
                <p className="text-sm text-destructive">
                    {errors.min_age ??
                        errors.max_age ??
                        errors.capacity ??
                        pageErrors.min_age ??
                        pageErrors.max_age ??
                        pageErrors.capacity}
                </p>
            )}
        </>
    );
}

/** Props for the class teacher field. */
type ClassTeacherFieldProps = ClassFieldProps & {
    teachers: Teacher[];
    pageErrors: PageProps['errors'];
};

/** Teacher assignment select for the class form. */
function ClassTeacherField({
    data,
    errors,
    setData,
    teachers,
    pageErrors,
}: ClassTeacherFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="teacher_id">Teacher</Label>
            <Select
                value={data.teacher_id}
                onValueChange={(value) => setData('teacher_id', value)}
            >
                <SelectTrigger id="teacher_id">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="none">Unassigned</SelectItem>
                    {teachers.map((teacher) => (
                        <SelectItem key={teacher.id} value={String(teacher.id)}>
                            {teacher.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            {(errors.teacher_id || pageErrors.teacher_id) && (
                <p className="text-sm text-destructive">
                    {errors.teacher_id ?? pageErrors.teacher_id}
                </p>
            )}
        </div>
    );
}

/** Props for the class active toggle. */
type ClassActiveToggleProps = {
    data: ClassFieldProps['data'];
    setData: ClassFieldProps['setData'];
};

/** Active-status checkbox for the class form. */
function ClassActiveToggle({ data, setData }: ClassActiveToggleProps) {
    return (
        <div className="flex items-center gap-2">
            <Checkbox
                id="is_active"
                checked={data.is_active}
                onCheckedChange={(value) =>
                    setData('is_active', value === true)
                }
            />
            <Label htmlFor="is_active" className="text-sm font-normal">
                Class is active
            </Label>
        </div>
    );
}

/** Props for the class dialog footer actions. */
type ClassFormFooterProps = {
    editing: ClassRow | null;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Cancel and submit actions for the class dialog. */
function ClassFormFooter({
    editing,
    processing,
    onOpenChange,
}: ClassFormFooterProps) {
    return (
        <DialogFooter>
            <Button
                type="button"
                variant="outline"
                onClick={() => onOpenChange(false)}
            >
                Cancel
            </Button>
            <Button type="submit" disabled={processing}>
                {editing ? 'Save changes' : 'Create class'}
            </Button>
        </DialogFooter>
    );
}

/** Create / edit class dialog with the class form and schedule builder. */
function ClassFormDialog({
    open,
    onOpenChange,
    editing,
    teachers,
    days,
    errors,
    form,
    onSubmit,
    onAddSession,
    onUpdateSession,
    onRemoveSession,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    editing: ClassRow | null;
    teachers: Teacher[];
    days: string[];
    errors: PageProps['errors'];
    form: ClassFormController;
    onSubmit: (event: React.FormEvent) => void;
    onAddSession: () => void;
    onUpdateSession: (
        index: number,
        field: keyof ScheduleSession,
        value: string,
    ) => void;
    onRemoveSession: (index: number) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {editing ? 'Edit class' : 'New class'}
                    </DialogTitle>
                    <DialogDescription>
                        Active classes cannot share an overlapping age range.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={onSubmit} className="space-y-4">
                    <ClassBasicFields
                        data={form.data}
                        errors={form.errors}
                        setData={form.setData}
                        pageErrors={errors}
                    />

                    <ClassTeacherField
                        data={form.data}
                        errors={form.errors}
                        setData={form.setData}
                        teachers={teachers}
                        pageErrors={errors}
                    />

                    <ScheduleEditor
                        schedule={form.data.schedule}
                        days={days}
                        onAdd={onAddSession}
                        onUpdate={onUpdateSession}
                        onRemove={onRemoveSession}
                    />

                    <ClassActiveToggle
                        data={form.data}
                        setData={form.setData}
                    />

                    <ClassFormFooter
                        editing={editing}
                        processing={form.processing}
                        onOpenChange={onOpenChange}
                    />
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** Weekly schedule builder for a class's sessions. */
function ScheduleEditor({
    schedule,
    days,
    onAdd,
    onUpdate,
    onRemove,
}: {
    schedule: ScheduleSession[];
    days: string[];
    onAdd: () => void;
    onUpdate: (
        index: number,
        field: keyof ScheduleSession,
        value: string,
    ) => void;
    onRemove: (index: number) => void;
}) {
    return (
        <div className="grid gap-2">
            <div className="flex items-center justify-between">
                <Label>Schedule</Label>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={onAdd}
                >
                    <Plus className="size-4" />
                    Add session
                </Button>
            </div>

            {schedule.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    No sessions yet.
                </p>
            )}

            {schedule.map((session, index) => (
                <div
                    key={index}
                    className="grid grid-cols-[1fr_auto_auto_auto] items-end gap-2"
                >
                    <div className="grid gap-1">
                        <Label htmlFor={`day-${index}`} className="text-xs">
                            Day
                        </Label>
                        <Select
                            value={session.day}
                            onValueChange={(value) =>
                                onUpdate(index, 'day', value)
                            }
                        >
                            <SelectTrigger id={`day-${index}`}>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {days.map((day) => (
                                    <SelectItem key={day} value={day}>
                                        {day.charAt(0).toUpperCase() +
                                            day.slice(1)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor={`start-${index}`} className="text-xs">
                            Start
                        </Label>
                        <Input
                            id={`start-${index}`}
                            type="time"
                            value={session.start_time}
                            onChange={(e) =>
                                onUpdate(index, 'start_time', e.target.value)
                            }
                        />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor={`end-${index}`} className="text-xs">
                            End
                        </Label>
                        <Input
                            id={`end-${index}`}
                            type="time"
                            value={session.end_time}
                            onChange={(e) =>
                                onUpdate(index, 'end_time', e.target.value)
                            }
                        />
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => onRemove(index)}
                        aria-label={`Remove session ${index + 1}`}
                    >
                        <X className="size-4" />
                    </Button>
                </div>
            ))}
        </div>
    );
}

AdminClasses.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Classes', href: '/admin/classes' },
    ],
};
