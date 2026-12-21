import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Lock } from 'lucide-react';

import { PageHero } from '@/components/marketing/page-hero';
import type { TeachingSummary } from '@/pages/marketing/teachings';

/** Single teaching page: public summary plus a prompt for the full lesson. */
export default function Teaching({
    teaching,
    related,
}: {
    teaching: TeachingSummary;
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

                {/* The full lesson is member-only; guests are invited to sign in. */}
                <div className="mt-8 flex flex-col items-start gap-4 rounded-3xl border-2 border-border bg-white p-6 sm:flex-row sm:items-center sm:justify-between sm:p-10">
                    <div className="flex items-start gap-3">
                        <Lock className="mt-0.5 size-5 text-gold-strong" />
                        <div>
                            <h2 className="text-lg">Full lesson notes</h2>
                            <p className="text-sm text-slate-ink">
                                Sign in to read the full notes, watch the video,
                                and download resources.
                            </p>
                        </div>
                    </div>
                    <Link
                        href="/login"
                        className="inline-flex shrink-0 items-center rounded-full bg-navy px-5 py-2.5 text-sm font-medium text-white hover:bg-navy/90"
                    >
                        Sign in to continue
                    </Link>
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
