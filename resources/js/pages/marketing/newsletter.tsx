import { Head, Link } from '@inertiajs/react';

import { PageHero } from '@/components/marketing/page-hero';
import type { Paginated } from '@/types';

/** A sent campaign summary shown in the public archive. */
type Campaign = {
    slug: string | null;
    subject: string;
    preview_text: string | null;
    sent_at: string | null;
};

/** Public, guest-accessible archive of sent newsletters. */
export default function NewsletterArchive({
    campaigns,
}: {
    campaigns: Paginated<Campaign>;
}) {
    return (
        <>
            <Head title="Newsletter Archive" />

            <PageHero
                eyebrow="Newsletter"
                title="Newsletter Archive"
                description="Catch up on our monthly prayer updates, ministry news, and testimonies."
            />

            <section className="mx-auto max-w-3xl px-4 py-12 sm:px-6">
                {campaigns.data.length === 0 ? (
                    <p
                        role="status"
                        className="rounded-3xl border-2 border-border bg-white p-10 text-center text-slate-ink"
                    >
                        No newsletters have been published yet. Subscribe below
                        to be the first to hear from us.
                    </p>
                ) : (
                    <ul className="flex flex-col gap-6">
                        {campaigns.data.map((campaign) => (
                            <li key={campaign.slug ?? campaign.subject}>
                                <Link
                                    href={`/newsletter/archive/${campaign.slug}`}
                                    className="block rounded-3xl border-2 border-border bg-white p-6 transition-shadow hover:shadow-lg"
                                >
                                    {campaign.sent_at && (
                                        <span className="font-mono text-xs tracking-widest text-gold-strong uppercase">
                                            {campaign.sent_at}
                                        </span>
                                    )}
                                    <h2 className="mt-2 text-xl">
                                        {campaign.subject}
                                    </h2>
                                    {campaign.preview_text && (
                                        <p className="mt-2 text-sm leading-relaxed text-slate-ink">
                                            {campaign.preview_text}
                                        </p>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {campaigns.last_page > 1 && (
                    <nav
                        aria-label="Newsletter pagination"
                        className="mt-10 flex flex-wrap justify-center gap-2"
                    >
                        {campaigns.links.map((link, index) =>
                            link.url ? (
                                <Link
                                    key={index}
                                    href={link.url}
                                    preserveScroll
                                    aria-current={
                                        link.active ? 'page' : undefined
                                    }
                                    className="rounded-full border-2 border-border bg-white px-4 py-1.5 text-sm text-slate-ink hover:border-navy"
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
