import { Head, Link, router } from '@inertiajs/react';
import { BookOpen } from 'lucide-react';
import { useState } from 'react';

import { Pagination } from '@/components/admin/pagination';
import { SearchInput } from '@/components/search-input';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { Paginated } from '@/types';

/** A published teaching summarised for the member portal list. */
type Teaching = {
    id: number;
    title: string;
    slug: string;
    category: string;
    summary: string;
    published_at: string | null;
};

/** Member portal list of published teachings with full-lesson access. */
export default function PortalTeachings({
    teachings,
    filters,
}: {
    teachings: Paginated<Teaching>;
    filters: { search: string };
}) {
    const [search, setSearch] = useState(filters.search ?? '');

    /** Re-query the list with the current title search. */
    function submit() {
        router.get(
            '/portal/teachings',
            search ? { search } : {},
            { preserveState: true, replace: true, preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Teachings" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-center gap-2">
                    <BookOpen className="size-5 text-muted-foreground" />
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Teachings
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Full notes, videos, and downloads for members.
                        </p>
                    </div>
                </div>

                <SearchInput
                    value={search}
                    onChange={setSearch}
                    onSubmit={submit}
                    placeholder="Search teachings by title…"
                    className="max-w-md"
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {teachings.data.map((teaching) => (
                        <Card key={teaching.id}>
                            <CardHeader>
                                <CardDescription>
                                    {teaching.category}
                                </CardDescription>
                                <CardTitle>{teaching.title}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                <p className="line-clamp-3 text-sm text-muted-foreground">
                                    {teaching.summary}
                                </p>
                                <Link
                                    href={`/portal/teachings/${teaching.slug}`}
                                    className="text-sm font-medium text-primary underline"
                                >
                                    Open lesson
                                </Link>
                            </CardContent>
                        </Card>
                    ))}
                    {teachings.data.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            {filters.search
                                ? 'No teachings match your search.'
                                : 'No teachings available yet.'}
                        </p>
                    )}
                </div>

                <Pagination paginator={teachings} />
            </div>
        </>
    );
}

PortalTeachings.layout = {
    breadcrumbs: [{ title: 'Teachings', href: '/portal/teachings' }],
};
