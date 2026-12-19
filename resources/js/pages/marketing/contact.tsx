import { Head, Link } from '@inertiajs/react';
import { Mail, MapPin, Phone, ShieldCheck } from 'lucide-react';

import { NewsletterForm } from '@/components/marketing/newsletter-form';
import { PageHero } from '@/components/marketing/page-hero';
import { SocialLinks } from '@/components/marketing/social-links';
import { Button } from '@/components/ui/button';
import { site } from '@/lib/site';

/** Contact details rendered as accessible cards. */
const details = [
    {
        icon: MapPin,
        label: 'Visit us',
        value: site.addressText,
        href: 'https://maps.google.com/?q='.concat(
            encodeURIComponent(site.addressText),
        ),
    },
    {
        icon: Mail,
        label: 'Email us',
        value: site.email,
        href: `mailto:${site.email}`,
    },
    {
        icon: Phone,
        label: 'Call or WhatsApp',
        value: site.phone,
        href: site.phoneHref,
    },
];

/** Contact page with location, contact channels, and safety assurances. */
export default function Contact() {
    return (
        <>
            <Head title="Contact" />

            <PageHero
                eyebrow="Get in Touch"
                title="Become a Member or Say Hello"
                description="We would love to hear from you. Reach out with any questions about the ministry or enrolling your child."
            />

            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
                <div className="grid gap-6 lg:grid-cols-3">
                    {details.map(({ icon: Icon, label, value, href }) => (
                        <a
                            key={label}
                            href={href}
                            target={label === 'Visit us' ? '_blank' : undefined}
                            rel={
                                label === 'Visit us'
                                    ? 'noopener noreferrer'
                                    : undefined
                            }
                            className="rounded-3xl border-2 border-border bg-white p-6 transition-shadow hover:shadow-lg"
                        >
                            <span className="flex size-12 items-center justify-center rounded-2xl bg-navy-soft text-navy">
                                <Icon className="size-6" aria-hidden="true" />
                            </span>
                            <p className="mt-4 font-mono text-xs tracking-widest text-slate-ink uppercase">
                                {label}
                            </p>
                            <p className="mt-1 font-medium text-ink">{value}</p>
                        </a>
                    ))}
                </div>

                <div className="mt-10 grid gap-8 rounded-3xl border-2 border-border bg-white p-8 lg:grid-cols-2 lg:p-12">
                    <div>
                        <span className="flex size-12 items-center justify-center rounded-2xl bg-gold-soft text-gold-strong">
                            <ShieldCheck className="size-6" aria-hidden="true" />
                        </span>
                        <h2 className="mt-4 text-2xl">
                            A Safe &amp; Vetted Team
                        </h2>
                        <p className="mt-3 text-slate-ink">
                            Every member of our team is vetted and trained to
                            the highest safeguarding standards, so you can have
                            complete confidence in the care your child
                            receives.
                        </p>
                        <div className="mt-6">
                            <SocialLinks />
                        </div>
                        <Button
                            asChild
                            className="mt-6 rounded-full bg-navy text-white hover:bg-navy-dark"
                        >
                            <Link href="/apply">Enrol a Child</Link>
                        </Button>
                    </div>
                    <div className="rounded-3xl bg-cloud p-6">
                        <h3 className="text-xl">Monthly Newsletter</h3>
                        <p className="mt-2 mb-4 text-sm text-slate-ink">
                            Prayer points and ministry updates, straight to
                            your inbox.
                        </p>
                        <NewsletterForm />
                    </div>
                </div>
            </section>
        </>
    );
}
