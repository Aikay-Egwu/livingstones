import { Head, router, useForm, usePage } from '@inertiajs/react';
import { ImagePlus, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { Pagination } from '@/components/admin/pagination';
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
import type { Paginated } from '@/types';

/** A gallery image attached to an event. */
type EventImage = { id: number; url: string; caption: string | null };

/** An event row in the admin list. */
type Event = {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    location: string | null;
    happened_at: string;
    images: EventImage[];
};

/** Values captured by the event form. */
type EventForm = {
    title: string;
    description: string;
    location: string;
    happened_at: string;
    images: File[];
};

/** Props supplied by the admin event controller. */
type PageProps = { events: Paginated<Event> };

/** Blank event form used when creating. */
const emptyEvent: EventForm = {
    title: '',
    description: '',
    location: '',
    happened_at: '',
    images: [],
};

/** Manage past events and their gallery images. */
export default function AdminEvents() {
    const { events } = usePage<PageProps>().props;

    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Event | null>(null);

    const form = useForm<EventForm>(emptyEvent);

    /** Open the dialog primed with a blank event. */
    function openCreate() {
        setEditing(null);
        form.reset();
        form.clearErrors();
        setOpen(true);
    }

    /** Open the dialog primed with an existing event. */
    function openEdit(event: Event) {
        setEditing(event);
        form.setData({
            title: event.title,
            description: event.description ?? '',
            location: event.location ?? '',
            happened_at: event.happened_at,
            images: [],
        });
        setOpen(true);
    }

    /** Create or update the event, closing the dialog on success. */
    function submit(e: React.FormEvent) {
        e.preventDefault();

        const options = {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => setOpen(false),
        };

        if (editing) {
            form.patch(`/admin/events/${editing.id}`, options);
        } else {
            form.post('/admin/events', options);
        }
    }

    /** Delete an event and all of its images after confirmation. */
    function remove(event: Event) {
        if (!confirm(`Delete “${event.title}” and its gallery?`)) {
            return;
        }

        router.delete(`/admin/events/${event.id}`, { preserveScroll: true });
    }

    return (
        <>
            <Head title="Events" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Events
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Curate the past events gallery.
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="size-4" />
                        New event
                    </Button>
                </div>

                <div className="space-y-4">
                    {events.data.map((event) => (
                        <Card key={event.id}>
                            <CardHeader className="flex-row items-start justify-between gap-4">
                                <div>
                                    <CardTitle>{event.title}</CardTitle>
                                    <CardDescription>
                                        {event.happened_at}
                                        {event.location
                                            ? ` · ${event.location}`
                                            : ''}
                                    </CardDescription>
                                </div>
                                <div className="flex gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => openEdit(event)}
                                    >
                                        <Pencil className="size-4" />
                                        Edit
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => remove(event)}
                                        aria-label={`Delete ${event.title}`}
                                    >
                                        <Trash2 className="size-4 text-destructive" />
                                    </Button>
                                </div>
                            </CardHeader>
                            <CardContent>
                                {event.description && (
                                    <p className="mb-4 text-sm text-muted-foreground">
                                        {event.description}
                                    </p>
                                )}
                                <div className="grid grid-cols-3 gap-2 sm:grid-cols-5">
                                    {event.images.map((image) => (
                                        <img
                                            key={image.id}
                                            src={image.url}
                                            alt={image.caption ?? event.title}
                                            className="aspect-square w-full rounded-lg object-cover"
                                            loading="lazy"
                                        />
                                    ))}
                                    {event.images.length === 0 && (
                                        <p className="col-span-full text-sm text-muted-foreground">
                                            No images uploaded.
                                        </p>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Pagination paginator={events} />
            </div>

            {/* Create / edit event dialog */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Edit event' : 'New event'}
                        </DialogTitle>
                        <DialogDescription>
                            Upload gallery images to showcase this event.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="event-title">Title *</Label>
                            <Input
                                id="event-title"
                                value={form.data.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                                required
                            />
                            {form.errors.title && (
                                <p className="text-sm text-destructive">
                                    {form.errors.title}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="happened_at">Date *</Label>
                                <Input
                                    id="happened_at"
                                    type="date"
                                    value={form.data.happened_at}
                                    onChange={(e) =>
                                        form.setData(
                                            'happened_at',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                {form.errors.happened_at && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.happened_at}
                                    </p>
                                )}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="location">Location</Label>
                                <Input
                                    id="location"
                                    value={form.data.location}
                                    onChange={(e) =>
                                        form.setData(
                                            'location',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="description">Description</Label>
                            <textarea
                                id="description"
                                rows={3}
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

                        {editing && editing.images.length > 0 && (
                            <div className="grid gap-2">
                                <Label>Existing images</Label>
                                <div className="grid grid-cols-4 gap-2">
                                    {editing.images.map((image) => (
                                        <img
                                            key={image.id}
                                            src={image.url}
                                            alt=""
                                            className="aspect-square w-full rounded-lg object-cover"
                                        />
                                    ))}
                                </div>
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="images">
                                <ImagePlus className="inline size-4" /> Add
                                images
                            </Label>
                            <Input
                                id="images"
                                type="file"
                                accept="image/*"
                                multiple
                                onChange={(e) =>
                                    form.setData(
                                        'images',
                                        Array.from(e.target.files ?? []),
                                    )
                                }
                            />
                            {form.errors['images.0'] && (
                                <p className="text-sm text-destructive">
                                    {form.errors['images.0']}
                                </p>
                            )}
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
                                {editing ? 'Save changes' : 'Create event'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

AdminEvents.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Events', href: '/admin/events' },
    ],
};
