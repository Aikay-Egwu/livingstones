import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

import { PageHero } from '@/components/marketing/page-hero';

/** A single archived campaign. */
type Campaign = {
    subject: string;
    body: string;
    sent_at: string | null;
};

/** Public view of a single sent newsletter. */
export default function NewsletterShow({ campaign }: { campaign: Campaign }) {
    return (
        <>
            <Head title={campaign.subject} />

            <PageHero
                eyebrow={campaign.sent_at ?? 'Newsletter'}
                title={campaign.subject}
            />

            <article className="mx-auto max-w-3xl px-4 py-12 sm:px-6">
                <Link
                    href="/newsletter/archive"
                    className="inline-flex items-center gap-2 text-sm font-medium text-navy hover:text-gold-strong"
                >
                    <ArrowLeft className="size-4" />
                    Back to archive
                </Link>

                {/* The body was sanitized before it was stored. */}
                <div
                    className="prose prose-slate mt-6 max-w-none leading-relaxed"
                    dangerouslySetInnerHTML={{ __html: campaign.body }}
                />
            </article>
        </>
    );
}
