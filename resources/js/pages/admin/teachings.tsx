import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Eye, EyeOff, Pencil, Plus, Settings2, Trash2, X } from 'lucide-react';
import { useState } from 'react';

import { Pagination } from '@/components/admin/pagination';
import RichTextEditor from '@/components/rich-text-editor';
import { SearchInput } from '@/components/search-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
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
import type { Paginated } from '@/types';

/** A downloadable or external resource link attached to a teaching. */
type TeachingResource = {
    title: string;
    url: string;
};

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
    resources: TeachingResource[];
    is_featured: boolean;
    published_at: string | null;
    is_live: boolean;
    class_ids: number[];
    class_names: string[];
};

/** A staff-managed teaching category. */
type Category = {
    id: number;
    name: string;
};

/** A class a teaching can be delivered to. */
type ClassOption = {
    id: number;
    name: string;
};

/** Values captured by the teaching form. */
type TeachingForm = {
    title: string;
    category: string;
    scripture: string;
    summary: string;
    body: string;
    video_url: string;
    resources: TeachingResource[];
    published_at: string;
    is_featured: boolean;
    class_ids: number[];
};

/** Props supplied by the admin teaching controller. */
type PageProps = {
    teachings: Paginated<Teaching>;
    categories: Category[];
    classes: ClassOption[];
    filters: { search: string };
};

/** Blank teaching form used when creating. */
const emptyTeaching: TeachingForm = {
    title: '',
    category: '',
    scripture: '',
    summary: '',
    body: '',
    video_url: '',
    resources: [],
    published_at: '',
    is_featured: false,
    class_ids: [],
};

/** Manage the weekly teachings archive. */
export default function AdminTeachings() {
    const { teachings, categories, classes, filters } =
        usePage<PageProps>().props;

    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Teaching | null>(null);
    const [categoriesOpen, setCategoriesOpen] = useState(false);
    const [search, setSearch] = useState(filters.search ?? '');

    const form = useForm<TeachingForm>(emptyTeaching);

    /** Re-query the list with the current title search. */
    function searchTeachings() {
        router.get(
            '/admin/teachings',
            search ? { search } : {},
            { preserveState: true, replace: true, preserveScroll: true },
        );
    }

    /** Open the dialog primed with a blank teaching. */
    function openCreate() {
        setEditing(null);
        form.setData(emptyTeaching);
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
            resources: teaching.resources ?? [],
            published_at: teaching.published_at ?? '',
            is_featured: teaching.is_featured,
            class_ids: teaching.class_ids,
        });
        setOpen(true);
    }

    /** Replace one resource row. */
    function setResource(index: number, patch: Partial<TeachingResource>) {
        const next = form.data.resources.map((resource, i) =>
            i === index ? { ...resource, ...patch } : resource,
        );
        form.setData('resources', next);
    }

    /** Append an empty resource row. */
    function addResource() {
        form.setData('resources', [
            ...form.data.resources,
            { title: '', url: '' },
        ]);
    }

    /** Remove a resource row. */
    function removeResource(index: number) {
        form.setData(
            'resources',
            form.data.resources.filter((_, i) => i !== index),
        );
    }

    /** Add or remove a class the teaching is delivered to. */
    function toggleClass(id: number, checked: boolean) {
        const next = checked
            ? [...form.data.class_ids, id]
            : form.data.class_ids.filter((classId) => classId !== id);
        form.setData('class_ids', next);
    }

    /** Create or update the teaching, closing the dialog on success. */
    function submit(event: React.FormEvent) {
        event.preventDefault();

        // Drop incomplete resource rows before sending.
        form.transform((data) => ({
            ...data,
            resources: data.resources.filter(
                (resource) => resource.title && resource.url,
            ),
        }));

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

    /** Publish or unpublish a teaching immediately. */
    function togglePublished(teaching: Teaching) {
        router.post(
            `/admin/teachings/${teaching.id}/${
                teaching.is_live ? 'unpublish' : 'publish'
            }`,
            {},
            { preserveScroll: true },
        );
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
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setCategoriesOpen(true)}
                        >
                            <Settings2 className="size-4" />
                            Categories
                        </Button>
                        <Button onClick={openCreate}>
                            <Plus className="size-4" />
                            New teaching
                        </Button>
                    </div>
                </div>

                <SearchInput
                    value={search}
                    onChange={setSearch}
                    onSubmit={searchTeachings}
                    placeholder="Search teachings by title…"
                    className="max-w-md"
                />

                <div className="space-y-3">
                    {teachings.data.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            {filters.search
                                ? 'No teachings match your search.'
                                : 'No teachings yet.'}
                        </p>
                    )}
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
                                    {teaching.class_names.length > 0 && (
                                        <CardDescription>
                                            Classes:{' '}
                                            {teaching.class_names.join(', ')}
                                        </CardDescription>
                                    )}
                                </div>
                                <div className="flex items-center gap-2">
                                    {teaching.is_featured && (
                                        <Badge>Featured</Badge>
                                    )}
                                    <Badge
                                        variant={
                                            teaching.is_live
                                                ? 'default'
                                                : 'secondary'
                                        }
                                    >
                                        {teaching.is_live
                                            ? 'Published'
                                            : teaching.published_at
                                              ? 'Scheduled'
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
                                        onClick={() =>
                                            togglePublished(teaching)
                                        }
                                    >
                                        {teaching.is_live ? (
                                            <EyeOff className="size-4" />
                                        ) : (
                                            <Eye className="size-4" />
                                        )}
                                        {teaching.is_live
                                            ? 'Unpublish'
                                            : 'Publish'}
                                    </Button>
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
                                <select
                                    id="category"
                                    value={form.data.category}
                                    onChange={(e) =>
                                        form.setData('category', e.target.value)
                                    }
                                    required
                                    className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                >
                                    <option value="">Select a category…</option>
                                    {categories.map((category) => (
                                        <option
                                            key={category.id}
                                            value={category.name}
                                        >
                                            {category.name}
                                        </option>
                                    ))}
                                </select>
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
                            <Label htmlFor="body">Content</Label>
                            <RichTextEditor
                                id="body"
                                value={form.data.body}
                                onChange={(html) => form.setData('body', html)}
                            />
                            {form.errors.body && (
                                <p className="text-sm text-destructive">
                                    {form.errors.body}
                                </p>
                            )}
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

                        {/* Resource links */}
                        <div className="grid gap-2">
                            <div className="flex items-center justify-between">
                                <Label>Resource links</Label>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={addResource}
                                >
                                    <Plus className="size-4" />
                                    Add link
                                </Button>
                            </div>
                            {form.data.resources.length === 0 && (
                                <p className="text-xs text-muted-foreground">
                                    Attach notes or downloads for parents.
                                </p>
                            )}
                            {form.data.resources.map((resource, index) => (
                                <div
                                    key={index}
                                    className="flex items-center gap-2"
                                >
                                    <Input
                                        value={resource.title}
                                        onChange={(e) =>
                                            setResource(index, {
                                                title: e.target.value,
                                            })
                                        }
                                        placeholder="Title"
                                    />
                                    <Input
                                        value={resource.url}
                                        onChange={(e) =>
                                            setResource(index, {
                                                url: e.target.value,
                                            })
                                        }
                                        placeholder="https://…"
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => removeResource(index)}
                                        aria-label="Remove link"
                                    >
                                        <X className="size-4" />
                                    </Button>
                                </div>
                            ))}
                        </div>

                        {/* Classes the teaching is delivered to */}
                        <div className="grid gap-2">
                            <Label>Classes</Label>
                            {classes.length === 0 && (
                                <p className="text-xs text-muted-foreground">
                                    No classes have been created yet.
                                </p>
                            )}
                            <div className="grid gap-2 sm:grid-cols-2">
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
                                                toggleClass(
                                                    option.id,
                                                    value === true,
                                                )
                                            }
                                        />
                                        {option.name}
                                    </label>
                                ))}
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

            {/* Category management dialog */}
            <CategoryDialog
                open={categoriesOpen}
                onOpenChange={setCategoriesOpen}
                categories={categories}
            />
        </>
    );
}

/** Inline create/rename/delete manager for teaching categories. */
function CategoryDialog({
    open,
    onOpenChange,
    categories,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    categories: Category[];
}) {
    const form = useForm({ name: '' });

    /** Create a category, then clear the field. */
    function create(event: React.FormEvent) {
        event.preventDefault();
        form.post('/admin/teaching-categories', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    /** Rename a category inline. */
    function rename(category: Category, name: string) {
        router.patch(
            `/admin/teaching-categories/${category.id}`,
            { name },
            { preserveScroll: true },
        );
    }

    /** Delete a category after confirmation. */
    function remove(category: Category) {
        if (!confirm(`Delete the “${category.name}” category?`)) {
            return;
        }

        router.delete(`/admin/teaching-categories/${category.id}`, {
            preserveScroll: true,
        });
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Teaching categories</DialogTitle>
                    <DialogDescription>
                        Categories group teachings in the public archive.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={create} className="flex gap-2">
                    <Input
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        placeholder="New category name"
                    />
                    <Button type="submit" disabled={form.processing}>
                        Add
                    </Button>
                </form>
                {form.errors.name && (
                    <p className="text-sm text-destructive">
                        {form.errors.name}
                    </p>
                )}

                <ul className="divide-y">
                    {categories.map((category) => (
                        <li
                            key={category.id}
                            className="flex items-center gap-2 py-2"
                        >
                            <Input
                                defaultValue={category.name}
                                onBlur={(e) => {
                                    if (
                                        e.target.value &&
                                        e.target.value !== category.name
                                    ) {
                                        rename(category, e.target.value);
                                    }
                                }}
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => remove(category)}
                                aria-label={`Delete ${category.name}`}
                            >
                                <Trash2 className="size-4 text-destructive" />
                            </Button>
                        </li>
                    ))}
                    {categories.length === 0 && (
                        <li className="py-2 text-sm text-muted-foreground">
                            No categories yet.
                        </li>
                    )}
                </ul>
            </DialogContent>
        </Dialog>
    );
}

AdminTeachings.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Teachings', href: '/admin/teachings' },
    ],
};
