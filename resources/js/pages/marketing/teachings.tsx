import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

import { PageHero } from '@/components/marketing/page-hero';
import { SearchInput } from '@/components/search-input';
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
                <TeachingsFilters
                    search={search}
                    onSearchChange={setSearch}
                    onSubmitSearch={() => applyFilters({ search })}
                    categories={categories}
                    activeCategory={filters.category}
                    onSelectCategory={(category) => applyFilters({ category })}
                />

                {/* Results */}
                <TeachingsList teachings={teachings.data} />

                {/* Pagination */}
                <TeachingsPagination
                    links={teachings.links}
                    lastPage={teachings.last_page}
                />
            </section>
        </>
    );
}

/** Search field plus category chip filter bar for the teachings archive. */
function TeachingsFilters({
    search,
    onSearchChange,
    onSubmitSearch,
    categories,
    activeCategory,
    onSelectCategory,
}: {
    search: string;
    onSearchChange: (value: string) => void;
    onSubmitSearch: () => void;
    categories: string[];
    activeCategory: string;
    onSelectCategory: (category: string) => void;
}) {
    return (
        <>
            {/* Search and category filter */}
            <SearchInput
                value={search}
                onChange={onSearchChange}
                onSubmit={onSubmitSearch}
                placeholder="Search teachings…"
                className="sm:max-w-md"
            />

            <div className="mt-6 flex flex-wrap gap-2">
                <button
                    type="button"
                    onClick={() => onSelectCategory('')}
                    className={cn(
                        'rounded-full border-2 px-4 py-1.5 text-sm font-medium transition-colors',
                        activeCategory === ''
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
                        onClick={() => onSelectCategory(category)}
                        className={cn(
                            'rounded-full border-2 px-4 py-1.5 text-sm font-medium transition-colors',
                            activeCategory === category
                                ? 'border-navy bg-navy text-white'
                                : 'border-border bg-white text-slate-ink hover:border-navy',
                        )}
                    >
                        {category}
                    </button>
                ))}
            </div>
        </>
    );
}

/** Single teaching entry rendered as a linked card. */
function TeachingCard({ teaching }: { teaching: TeachingSummary }) {
    return (
        <li>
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
    );
}

/** Grid of teaching cards, or an empty state when nothing matches. */
function TeachingsList({ teachings }: { teachings: TeachingSummary[] }) {
    if (teachings.length === 0) {
        return (
            <p
                role="status"
                className="mt-12 rounded-3xl border-2 border-border bg-white p-10 text-center text-slate-ink"
            >
                No teachings match your search yet. Try a different
                category or keyword.
            </p>
        );
    }

    return (
        <ul className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {teachings.map((teaching) => (
                <TeachingCard key={teaching.id} teaching={teaching} />
            ))}
        </ul>
    );
}

/** Pagination controls for the teachings archive. */
function TeachingsPagination({
    links,
    lastPage,
}: {
    links: Paginated<TeachingSummary>['links'];
    lastPage: number;
}) {
    if (lastPage <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Teaching pagination"
            className="mt-10 flex flex-wrap justify-center gap-2"
        >
            {links.map((link, index) =>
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
    );
}
