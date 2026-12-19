import { Head, Link, router } from '@inertiajs/react';
import { CalendarDays, MapPin } from 'lucide-react';

import { PageHero } from '@/components/marketing/page-hero';
import { cn } from '@/lib/utils';

/** An event with its gallery images. */
export type EventWithImages = {
    id: number;
    title: string;
    slug: string;
    description: string;
    happened_at: string;
    location: string | null;
    images: { id: number; url: string; caption: string | null }[];
};

/** Past events gallery with year-based date filtering. */
export default function Events({
    events,
    years,
    filters,
}: {
    events: EventWithImages[];
    years: number[];
    filters: { year: string };
}) {
    /** Filter the gallery to a single year. */
    function filterByYear(year: string) {
        router.get(
            '/events',
            { year },
            { preserveState: true, replace: true, preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Past Events" />

            <PageHero
                eyebrow="Gallery"
                title="Past Events"
                description="A look back at the moments, milestones, and memories we have shared together."
            />

            <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6">
                {/* Year filter */}
                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        onClick={() => filterByYear('')}
                        className={cn(
                            'rounded-full border-2 px-4 py-1.5 text-sm font-medium transition-colors',
                            filters.year === ''
                                ? 'border-navy bg-navy text-white'
                                : 'border-border bg-white text-slate-ink hover:border-navy',
                        )}
                    >
                        All years
                    </button>
                    {years.map((year) => (
                        <button
                            key={year}
                            type="button"
                            onClick={() => filterByYear(String(year))}
                            className={cn(
                                'rounded-full border-2 px-4 py-1.5 text-sm font-medium transition-colors',
                                filters.year === String(year)
                                    ? 'border-navy bg-navy text-white'
                                    : 'border-border bg-white text-slate-ink hover:border-navy',
                            )}
                        >
                            {year}
                        </button>
                    ))}
                </div>

                {events.length === 0 ? (
                    <p
                        role="status"
                        className="mt-12 rounded-3xl border-2 border-border bg-white p-10 text-center text-slate-ink"
                    >
                        No events to show for this period yet. Check back soon.
                    </p>
                ) : (
                    <div className="mt-10 space-y-12">
                        {events.map((event) => (
                            <article
                                key={event.id}
                                className="overflow-hidden rounded-3xl border-2 border-border bg-white"
                            >
                                <div className="grid gap-6 p-6 sm:p-8">
                                    <div>
                                        <h2 className="text-2xl">
                                            {event.title}
                                        </h2>
                                        <div className="mt-2 flex flex-wrap gap-4 text-sm text-slate-ink">
                                            <span className="flex items-center gap-2">
                                                <CalendarDays
                                                    className="size-4 text-gold"
                                                    aria-hidden="true"
                                                />
                                                <time
                                                    dateTime={event.happened_at}
                                                >
                                                    {new Date(
                                                        event.happened_at,
                                                    ).toLocaleDateString(
                                                        'en-GB',
                                                        {
                                                            day: 'numeric',
                                                            month: 'long',
                                                            year: 'numeric',
                                                        },
                                                    )}
                                                </time>
                                            </span>
                                            {event.location && (
                                                <span className="flex items-center gap-2">
                                                    <MapPin
                                                        className="size-4 text-gold"
                                                        aria-hidden="true"
                                                    />
                                                    {event.location}
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-4 leading-relaxed text-slate-ink">
                                            {event.description}
                                        </p>
                                    </div>

                                    {event.images.length > 0 && (
                                        <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                                            {event.images.map((image) => (
                                                <li key={image.id}>
                                                    <img
                                                        src={image.url}
                                                        alt={
                                                            image.caption ??
                                                            `${event.title} photo`
                                                        }
                                                        loading="lazy"
                                                        className="aspect-[4/3] w-full rounded-2xl border border-border object-cover"
                                                        width={400}
                                                        height={300}
                                                    />
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>
                            </article>
                        ))}
                    </div>
                )}

                <div className="mt-12 text-center">
                    <Link
                        href="/apply"
                        className="inline-flex rounded-full bg-navy px-6 py-3 text-sm font-medium text-white hover:bg-navy-dark"
                    >
                        Be part of our next event
                    </Link>
                </div>
            </section>
        </>
    );
}
