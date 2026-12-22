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
                <TeachingsHeader
                    onManageCategories={() => setCategoriesOpen(true)}
                    onCreate={openCreate}
                />

                <SearchInput
                    value={search}
                    onChange={setSearch}
                    onSubmit={searchTeachings}
                    placeholder="Search teachings by title…"
                    className="max-w-md"
                />

                <TeachingsList
                    teachings={teachings.data}
                    hasSearch={Boolean(filters.search)}
                    onTogglePublished={togglePublished}
                    onEdit={openEdit}
                    onRemove={remove}
                />

                <Pagination paginator={teachings} />
            </div>

            {/* Create / edit teaching dialog */}
            <TeachingFormDialog
                open={open}
                onOpenChange={setOpen}
                editing={editing}
                categories={categories}
                classes={classes}
                form={form}
                onSetResource={setResource}
                onAddResource={addResource}
                onRemoveResource={removeResource}
                onToggleClass={toggleClass}
                onSubmit={submit}
            />

            {/* Category management dialog */}
            <CategoryDialog
                open={categoriesOpen}
                onOpenChange={setCategoriesOpen}
                categories={categories}
            />
        </>
    );
}

/** Props for the page heading with the categories and create actions. */
type TeachingsHeaderProps = {
    onManageCategories: () => void;
    onCreate: () => void;
};

/** Page heading with the categories and new-teaching actions. */
function TeachingsHeader({
    onManageCategories,
    onCreate,
}: TeachingsHeaderProps) {
    return (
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
                <Button variant="outline" onClick={onManageCategories}>
                    <Settings2 className="size-4" />
                    Categories
                </Button>
                <Button onClick={onCreate}>
                    <Plus className="size-4" />
                    New teaching
                </Button>
            </div>
        </div>
    );
}

/** Props for the teaching list. */
type TeachingsListProps = {
    teachings: Teaching[];
    hasSearch: boolean;
    onTogglePublished: (teaching: Teaching) => void;
    onEdit: (teaching: Teaching) => void;
    onRemove: (teaching: Teaching) => void;
};

/** Teaching list: an empty state plus a card per teaching. */
function TeachingsList({
    teachings,
    hasSearch,
    onTogglePublished,
    onEdit,
    onRemove,
}: TeachingsListProps) {
    return (
        <div className="space-y-3">
            {teachings.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    {hasSearch
                        ? 'No teachings match your search.'
                        : 'No teachings yet.'}
                </p>
            )}
            {teachings.map((teaching) => (
                <TeachingCard
                    key={teaching.id}
                    teaching={teaching}
                    onTogglePublished={onTogglePublished}
                    onEdit={onEdit}
                    onRemove={onRemove}
                />
            ))}
        </div>
    );
}

/** Props for a single teaching card. */
type TeachingCardProps = {
    teaching: Teaching;
    onTogglePublished: (teaching: Teaching) => void;
    onEdit: (teaching: Teaching) => void;
    onRemove: (teaching: Teaching) => void;
};

/** A single teaching card with metadata, status badges, and row actions. */
function TeachingCard({
    teaching,
    onTogglePublished,
    onEdit,
    onRemove,
}: TeachingCardProps) {
    return (
        <Card>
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
                    {teaching.published_at ?? 'Not yet published'}
                </span>
                <div className="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => onTogglePublished(teaching)}
                    >
                        {teaching.is_live ? (
                            <EyeOff className="size-4" />
                        ) : (
                            <Eye className="size-4" />
                        )}
                        {teaching.is_live ? 'Unpublish' : 'Publish'}
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => onEdit(teaching)}
                    >
                        <Pencil className="size-4" />
                        Edit
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => onRemove(teaching)}
                        aria-label={`Delete ${teaching.title}`}
                    >
                        <Trash2 className="size-4 text-destructive" />
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

/** Props for the editable resource links field. */
type ResourceLinksFieldProps = {
    resources: TeachingResource[];
    onAdd: () => void;
    onRemove: (index: number) => void;
    onChange: (index: number, patch: Partial<TeachingResource>) => void;
};

/** Editable list of resource link rows for the teaching form. */
function ResourceLinksField({
    resources,
    onAdd,
    onRemove,
    onChange,
}: ResourceLinksFieldProps) {
    return (
        <div className="grid gap-2">
            {/* Resource links */}
            <div className="flex items-center justify-between">
                <Label>Resource links</Label>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={onAdd}
                >
                    <Plus className="size-4" />
                    Add link
                </Button>
            </div>
            {resources.length === 0 && (
                <p className="text-xs text-muted-foreground">
                    Attach notes or downloads for parents.
                </p>
            )}
            {resources.map((resource, index) => (
                <div
                    key={index}
                    className="flex items-center gap-2"
                >
                    <Input
                        value={resource.title}
                        onChange={(e) =>
                            onChange(index, {
                                title: e.target.value,
                            })
                        }
                        placeholder="Title"
                    />
                    <Input
                        value={resource.url}
                        onChange={(e) =>
                            onChange(index, {
                                url: e.target.value,
                            })
                        }
                        placeholder="https://…"
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => onRemove(index)}
                        aria-label="Remove link"
                    >
                        <X className="size-4" />
                    </Button>
                </div>
            ))}
        </div>
    );
}

/** Props for the teaching class picker. */
type ClassPickerProps = {
    classes: ClassOption[];
    selectedIds: number[];
    onToggle: (id: number, checked: boolean) => void;
};

/** Checkbox grid to pick the classes a teaching is delivered to. */
function ClassPicker({ classes, selectedIds, onToggle }: ClassPickerProps) {
    return (
        <div className="grid gap-2">
            {/* Classes the teaching is delivered to */}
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
                            checked={selectedIds.includes(option.id)}
                            onCheckedChange={(value) =>
                                onToggle(option.id, value === true)
                            }
                        />
                        {option.name}
                    </label>
                ))}
            </div>
        </div>
    );
}

/** Inertia form controller for the teaching form. */
type TeachingFormController = ReturnType<typeof useForm<TeachingForm>>;

/** Shared form bindings passed to the teaching form field groups. */
type TeachingFieldProps = {
    data: TeachingFormController['data'];
    errors: TeachingFormController['errors'];
    setData: TeachingFormController['setData'];
};

/** Props for the teaching basic info field group. */
type TeachingBasicFieldsProps = TeachingFieldProps & {
    categories: Category[];
};

/** Title, category, scripture, and summary inputs for the teaching form. */
function TeachingBasicFields({
    data,
    errors,
    setData,
    categories,
}: TeachingBasicFieldsProps) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="title">Title *</Label>
                <Input
                    id="title"
                    value={data.title}
                    onChange={(e) => setData('title', e.target.value)}
                    required
                />
                {errors.title && (
                    <p className="text-sm text-destructive">
                        {errors.title}
                    </p>
                )}
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="category">Category *</Label>
                    <select
                        id="category"
                        value={data.category}
                        onChange={(e) =>
                            setData('category', e.target.value)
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
                    {errors.category && (
                        <p className="text-sm text-destructive">
                            {errors.category}
                        </p>
                    )}
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="scripture">Scripture</Label>
                    <Input
                        id="scripture"
                        value={data.scripture}
                        onChange={(e) =>
                            setData('scripture', e.target.value)
                        }
                    />
                </div>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="summary">Summary</Label>
                <textarea
                    id="summary"
                    rows={2}
                    value={data.summary}
                    onChange={(e) => setData('summary', e.target.value)}
                    className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                />
            </div>
        </>
    );
}

/** Content body editor for the teaching form. */
function TeachingContentField({ data, errors, setData }: TeachingFieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="body">Content</Label>
            <RichTextEditor
                id="body"
                value={data.body}
                onChange={(html) => setData('body', html)}
            />
            {errors.body && (
                <p className="text-sm text-destructive">
                    {errors.body}
                </p>
            )}
        </div>
    );
}

/** Video URL and publish date inputs for the teaching form. */
function TeachingMediaFields({ data, errors, setData }: TeachingFieldProps) {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div className="grid gap-2">
                <Label htmlFor="video_url">Video URL</Label>
                <Input
                    id="video_url"
                    type="url"
                    value={data.video_url}
                    onChange={(e) =>
                        setData('video_url', e.target.value)
                    }
                />
                {errors.video_url && (
                    <p className="text-sm text-destructive">
                        {errors.video_url}
                    </p>
                )}
            </div>
            <div className="grid gap-2">
                <Label htmlFor="published_at">Publish date</Label>
                <Input
                    id="published_at"
                    type="date"
                    value={data.published_at}
                    onChange={(e) =>
                        setData('published_at', e.target.value)
                    }
                />
            </div>
        </div>
    );
}

/** Props for the teaching featured toggle. */
type TeachingFeaturedToggleProps = {
    data: TeachingFieldProps['data'];
    setData: TeachingFieldProps['setData'];
};

/** Featured-on-home checkbox for the teaching form. */
function TeachingFeaturedToggle({
    data,
    setData,
}: TeachingFeaturedToggleProps) {
    return (
        <label className="flex items-center gap-2 text-sm">
            <input
                type="checkbox"
                checked={data.is_featured}
                onChange={(e) =>
                    setData('is_featured', e.target.checked)
                }
                className="size-4 accent-[#003c7c]"
            />
            Feature this teaching on the home page
        </label>
    );
}

/** Props for the teaching dialog footer actions. */
type TeachingFormFooterProps = {
    editing: Teaching | null;
    processing: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Cancel and submit actions for the teaching dialog. */
function TeachingFormFooter({
    editing,
    processing,
    onOpenChange,
}: TeachingFormFooterProps) {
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
                {editing ? 'Save changes' : 'Create teaching'}
            </Button>
        </DialogFooter>
    );
}

/** Props for the create/edit teaching dialog. */
type TeachingFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    editing: Teaching | null;
    categories: Category[];
    classes: ClassOption[];
    form: TeachingFormController;
    onSetResource: (index: number, patch: Partial<TeachingResource>) => void;
    onAddResource: () => void;
    onRemoveResource: (index: number) => void;
    onToggleClass: (id: number, checked: boolean) => void;
    onSubmit: (event: React.FormEvent) => void;
};

/** Create/edit teaching dialog wrapping the full teaching form. */
function TeachingFormDialog({
    open,
    onOpenChange,
    editing,
    categories,
    classes,
    form,
    onSetResource,
    onAddResource,
    onRemoveResource,
    onToggleClass,
    onSubmit,
}: TeachingFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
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

                <form onSubmit={onSubmit} className="space-y-4">
                    <TeachingBasicFields
                        data={form.data}
                        errors={form.errors}
                        setData={form.setData}
                        categories={categories}
                    />

                    <TeachingContentField
                        data={form.data}
                        errors={form.errors}
                        setData={form.setData}
                    />

                    <TeachingMediaFields
                        data={form.data}
                        errors={form.errors}
                        setData={form.setData}
                    />

                    <ResourceLinksField
                        resources={form.data.resources}
                        onAdd={onAddResource}
                        onRemove={onRemoveResource}
                        onChange={onSetResource}
                    />

                    <ClassPicker
                        classes={classes}
                        selectedIds={form.data.class_ids}
                        onToggle={onToggleClass}
                    />

                    <TeachingFeaturedToggle
                        data={form.data}
                        setData={form.setData}
                    />

                    <TeachingFormFooter
                        editing={editing}
                        processing={form.processing}
                        onOpenChange={onOpenChange}
                    />
                </form>
            </DialogContent>
        </Dialog>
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
