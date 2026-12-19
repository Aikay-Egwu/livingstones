import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

import { PageHero } from '@/components/marketing/page-hero';
import type { TeachingSummary } from '@/pages/marketing/teachings';

/** Full teaching record including body content. */
export type TeachingDetail = TeachingSummary & {
    body: string;
    video_url: string | null;
};

/** Single teaching page with its full body and related entries. */
export default function Teaching({
    teaching,
    related,
}: {
    teaching: TeachingDetail;
    related: TeachingSummary[];
}) {
    return (
        <>
            <Head title={teaching.title} />

            <PageHero
                eyebrow={teaching.category}
                title={teaching.title}
                description={teaching.scripture ?? undefined}
            />

            <article className="mx-auto max-w-3xl px-4 py-12 sm:px-6">
                <Link
                    href="/teachings"
                    className="inline-flex items-center gap-2 text-sm font-medium text-navy hover:text-gold-strong"
                >
                    <ArrowLeft className="size-4" />
                    Back to teachings
                </Link>

                <p className="mt-6 text-lg leading-relaxed text-slate-ink">
                    {teaching.summary}
                </p>

                {teaching.video_url && (
                    <a
                        href={teaching.video_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="mt-4 inline-block text-sm font-medium text-navy underline"
                    >
                        Watch the video teaching
                    </a>
                )}

                <div className="mt-8 rounded-3xl border-2 border-border bg-white p-6 sm:p-10">
                    <p className="leading-relaxed whitespace-pre-line text-ink">
                        {teaching.body}
                    </p>
                </div>

                {related.length > 0 && (
                    <section className="mt-12">
                        <h2 className="text-2xl">More Teachings</h2>
                        <ul className="mt-4 grid gap-4 sm:grid-cols-3">
                            {related.map((item) => (
                                <li key={item.id}>
                                    <Link
                                        href={`/teachings/${item.slug}`}
                                        className="block h-full rounded-2xl border-2 border-border bg-white p-5 transition-shadow hover:shadow-lg"
                                    >
                                        <span className="font-mono text-xs tracking-widest text-gold-strong uppercase">
                                            {item.category}
                                        </span>
                                        <h3 className="mt-2 text-lg">
                                            {item.title}
                                        </h3>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </article>
        </>
    );
}
