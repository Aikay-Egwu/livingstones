import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';

import { PageHero } from '@/components/marketing/page-hero';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

/** A published teaching as returned by the API resource. */
export type TeachingSummary = {
    id: number;
    title: string;
    slug: string;
    category: string;
    scripture: string | null;
    summary: string;
    published_at: string | null;
};

/** Pagination envelope matching Laravel's paginator JSON. */
export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
};

/** Searchable, categorised archive of weekly teachings. */
export default function Teachings({
    teachings,
    categories,
    filters,
}: {
    teachings: Paginated<TeachingSummary>;
    categories: string[];
    filters: { search: string; category: string };
}) {
    const [search, setSearch] = useState(filters.search ?? '');

    /** Re-query the archive, preserving the active category filter. */
    function applyFilters(next: Partial<{ search: string; category: string }>) {
        router.get(
            '/teachings',
            { search, category: filters.category, ...next },
            { preserveState: true, replace: true, preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Weekly Teachings" />

            <PageHero
                eyebrow="Teachings Archive"
                title="Weekly Teachings"
                description="Browse past teachings by category, or search for a story or topic."
            />

            <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6">
                {/* Search and category filter */}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilters({ search });
                    }}
                    className="flex flex-col gap-4 sm:flex-row sm:items-center"
                >
                    <div className="relative flex-1">
                        <Search
                            className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-ink"
                            aria-hidden="true"
                        />
                        <label htmlFor="teaching-search" className="sr-only">
                            Search teachings
                        </label>
                        <Input
                            id="teaching-search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search teachings…"
                            className="pl-9"
                        />
                    </div>
                    <Button
                        type="submit"
                        className="rounded-full bg-navy text-white hover:bg-navy-dark"
                    >
                        Search
                    </Button>
                </form>

                <div className="mt-6 flex flex-wrap gap-2">
                    <button
                        type="button"
                        onClick={() => applyFilters({ category: '' })}
                        className={cn(
                            'rounded-full border-2 px-4 py-1.5 text-sm font-medium transition-colors',
                            filters.category === ''
                                ? 'border-navy bg-navy text-white'
                                : 'border-border bg-white text-slate-ink hover:border-navy',
                        )}
                    >
                        All
                    </button>
                    {categories.map((category) => (
                        <button
                            key={category}
                            type="button"
                            onClick={() => applyFilters({ category })}
                            className={cn(
                                'rounded-full border-2 px-4 py-1.5 text-sm font-medium transition-colors',
                                filters.category === category
                                    ? 'border-navy bg-navy text-white'
                                    : 'border-border bg-white text-slate-ink hover:border-navy',
                            )}
                        >
                            {category}
                        </button>
                    ))}
                </div>

                {/* Results */}
                {teachings.data.length === 0 ? (
                    <p
                        role="status"
                        className="mt-12 rounded-3xl border-2 border-border bg-white p-10 text-center text-slate-ink"
                    >
                        No teachings match your search yet. Try a different
                        category or keyword.
                    </p>
                ) : (
                    <ul className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {teachings.data.map((teaching) => (
                            <li key={teaching.id}>
                                <Link
                                    href={`/teachings/${teaching.slug}`}
                                    className="flex h-full flex-col rounded-3xl border-2 border-border bg-white p-6 transition-shadow hover:shadow-lg"
                                >
                                    <span className="font-mono text-xs tracking-widest text-gold-strong uppercase">
                                        {teaching.category}
                                    </span>
                                    <h2 className="mt-2 text-xl">
                                        {teaching.title}
                                    </h2>
                                    {teaching.scripture && (
                                        <p className="mt-1 text-sm text-slate-ink">
                                            {teaching.scripture}
                                        </p>
                                    )}
                                    <p className="mt-3 line-clamp-3 flex-1 text-sm leading-relaxed text-slate-ink">
                                        {teaching.summary}
                                    </p>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {/* Pagination */}
                {teachings.last_page > 1 && (
                    <nav
                        aria-label="Teaching pagination"
                        className="mt-10 flex flex-wrap justify-center gap-2"
                    >
                        {teachings.links.map((link, index) =>
                            link.url ? (
                                <Link
                                    key={index}
                                    href={link.url}
                                    preserveScroll
                                    aria-current={
                                        link.active ? 'page' : undefined
                                    }
                                    className={cn(
                                        'rounded-full border-2 px-4 py-1.5 text-sm',
                                        link.active
                                            ? 'border-navy bg-navy text-white'
                                            : 'border-border bg-white text-slate-ink hover:border-navy',
                                    )}
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ) : (
                                <span
                                    key={index}
                                    className="rounded-full border-2 border-border px-4 py-1.5 text-sm text-slate-ink opacity-50"
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ),
                        )}
                    </nav>
                )}
            </section>
        </>
    );
}
