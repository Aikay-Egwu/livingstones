import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';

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

/** A teaching row in the admin list. */
type Teaching = {
    id: number;
    title: string;
    slug: string;
    category: string;
    scripture: string | null;
    summary: string | null;
    body: string | null;
    video_url: string | null;
    is_featured: boolean;
    published_at: string | null;
};

/** Values captured by the teaching form. */
type TeachingForm = {
    title: string;
    category: string;
    scripture: string;
    summary: string;
    body: string;
    video_url: string;
    published_at: string;
    is_featured: boolean;
};

/** Props supplied by the admin teaching controller. */
type PageProps = {
    teachings: Paginated<Teaching>;
    categories: string[];
};

/** Blank teaching form used when creating. */
const emptyTeaching: TeachingForm = {
    title: '',
    category: '',
    scripture: '',
    summary: '',
    body: '',
    video_url: '',
    published_at: '',
    is_featured: false,
};

/** Manage the weekly teachings archive. */
export default function AdminTeachings() {
    const { teachings, categories } = usePage<PageProps>().props;

    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Teaching | null>(null);

    const form = useForm<TeachingForm>(emptyTeaching);

    /** Open the dialog primed with a blank teaching. */
    function openCreate() {
        setEditing(null);
        form.reset();
        form.clearErrors();
        setOpen(true);
    }

    /** Open the dialog primed with an existing teaching. */
    function openEdit(teaching: Teaching) {
        setEditing(teaching);
        form.setData({
            title: teaching.title,
            category: teaching.category,
            scripture: teaching.scripture ?? '',
            summary: teaching.summary ?? '',
            body: teaching.body ?? '',
            video_url: teaching.video_url ?? '',
            published_at: teaching.published_at ?? '',
            is_featured: teaching.is_featured,
        });
        setOpen(true);
    }

    /** Create or update the teaching, closing the dialog on success. */
    function submit(event: React.FormEvent) {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        };

        if (editing) {
            form.patch(`/admin/teachings/${editing.id}`, options);
        } else {
            form.post('/admin/teachings', options);
        }
    }

    /** Delete a teaching after confirmation. */
    function remove(teaching: Teaching) {
        if (!confirm(`Delete “${teaching.title}”?`)) {
            return;
        }

        router.delete(`/admin/teachings/${teaching.id}`, {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title="Teachings" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Teachings
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Create and publish weekly teachings.
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="size-4" />
                        New teaching
                    </Button>
                </div>

                <div className="space-y-3">
                    {teachings.data.map((teaching) => (
                        <Card key={teaching.id}>
                            <CardHeader className="flex-row items-start justify-between gap-4">
                                <div>
                                    <CardTitle>{teaching.title}</CardTitle>
                                    <CardDescription>
                                        {teaching.category}
                                        {teaching.scripture
                                            ? ` · ${teaching.scripture}`
                                            : ''}
                                    </CardDescription>
                                </div>
                                <div className="flex items-center gap-2">
                                    {teaching.is_featured && (
                                        <Badge>Featured</Badge>
                                    )}
                                    <Badge
                                        variant={
                                            teaching.published_at
                                                ? 'default'
                                                : 'secondary'
                                        }
                                    >
                                        {teaching.published_at
                                            ? 'Published'
                                            : 'Draft'}
                                    </Badge>
                                </div>
                            </CardHeader>
                            <CardContent className="flex items-center justify-between gap-2">
                                <span className="text-xs text-muted-foreground">
                                    {teaching.published_at ??
                                        'Not yet published'}
                                </span>
                                <div className="flex gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => openEdit(teaching)}
                                    >
                                        <Pencil className="size-4" />
                                        Edit
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => remove(teaching)}
                                        aria-label={`Delete ${teaching.title}`}
                                    >
                                        <Trash2 className="size-4 text-destructive" />
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Pagination paginator={teachings} />
            </div>

            {/* Create / edit teaching dialog */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Edit teaching' : 'New teaching'}
                        </DialogTitle>
                        <DialogDescription>
                            Set a publish date to make it visible on the public
                            site.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="title">Title *</Label>
                            <Input
                                id="title"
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
                                <Label htmlFor="category">Category *</Label>
                                <Input
                                    id="category"
                                    list="teaching-categories"
                                    value={form.data.category}
                                    onChange={(e) =>
                                        form.setData(
                                            'category',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                <datalist id="teaching-categories">
                                    {categories.map((category) => (
                                        <option
                                            key={category}
                                            value={category}
                                        />
                                    ))}
                                </datalist>
                                {form.errors.category && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.category}
                                    </p>
                                )}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="scripture">Scripture</Label>
                                <Input
                                    id="scripture"
                                    value={form.data.scripture}
                                    onChange={(e) =>
                                        form.setData(
                                            'scripture',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="summary">Summary</Label>
                            <textarea
                                id="summary"
                                rows={2}
                                value={form.data.summary}
                                onChange={(e) =>
                                    form.setData('summary', e.target.value)
                                }
                                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="body">Body</Label>
                            <textarea
                                id="body"
                                rows={6}
                                value={form.data.body}
                                onChange={(e) =>
                                    form.setData('body', e.target.value)
                                }
                                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="video_url">Video URL</Label>
                                <Input
                                    id="video_url"
                                    type="url"
                                    value={form.data.video_url}
                                    onChange={(e) =>
                                        form.setData(
                                            'video_url',
                                            e.target.value,
                                        )
                                    }
                                />
                                {form.errors.video_url && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.video_url}
                                    </p>
                                )}
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="published_at">
                                    Publish date
                                </Label>
                                <Input
                                    id="published_at"
                                    type="date"
                                    value={form.data.published_at}
                                    onChange={(e) =>
                                        form.setData(
                                            'published_at',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>

                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.is_featured}
                                onChange={(e) =>
                                    form.setData(
                                        'is_featured',
                                        e.target.checked,
                                    )
                                }
                                className="size-4 accent-[#00315e]"
                            />
                            Feature this teaching on the home page
                        </label>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpen(false)}
                            >
                                Cancel
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {editing ? 'Save changes' : 'Create teaching'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

AdminTeachings.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Teachings', href: '/admin/teachings' },
    ],
};
