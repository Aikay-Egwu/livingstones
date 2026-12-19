import { Head, Link } from '@inertiajs/react';

import { PageHero } from '@/components/marketing/page-hero';
import { Button } from '@/components/ui/button';

/** Copy shown for each possible subscription outcome. */
const messages = {
    confirmed: {
        eyebrow: 'Subscribed',
        title: 'Subscription Confirmed',
        description:
            'Thank you — your email address is now confirmed and you will receive our monthly prayer updates.',
    },
    unsubscribed: {
        eyebrow: 'Unsubscribed',
        title: 'You Have Been Unsubscribed',
        description:
            'You have been removed from our mailing list. You are welcome to subscribe again at any time.',
    },
    invalid: {
        eyebrow: 'Link Expired',
        title: 'This Link Is No Longer Valid',
        description:
            'We could not find a subscription matching this link. Please subscribe again from our website.',
    },
} as const;

/** Generic result page for newsletter confirm / unsubscribe actions. */
export default function NewsletterStatus({
    status,
}: {
    status: keyof typeof messages;
}) {
    const message = messages[status];

    return (
        <>
            <Head title={message.title} />

            <PageHero
                eyebrow={message.eyebrow}
                title={message.title}
                description={message.description}
            >
                <Button
                    asChild
                    className="rounded-full bg-gold text-navy-dark hover:bg-gold/90"
                >
                    <Link href="/">Return Home</Link>
                </Button>
            </PageHero>
        </>
    );
}
