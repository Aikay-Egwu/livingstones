import { Link } from '@inertiajs/react';
import { Mail, MapPin, Phone } from 'lucide-react';

import { NewsletterForm } from '@/components/marketing/newsletter-form';
import { SocialLinks } from '@/components/marketing/social-links';
import { navigation, site } from '@/lib/site';

/** Site-wide footer: brand, quick links, contact details, newsletter, and social links. */
export function SiteFooter() {
    const year = new Date().getFullYear();

    return (
        <footer className="border-t-2 border-border bg-white">
            <div className="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-4">
                <div className="flex flex-col gap-4">
                    <img
                        src="/livingstone.jpeg"
                        alt={site.name}
                        className="h-10 w-auto self-start rounded"
                    />
                    <p className="text-sm leading-relaxed text-slate-ink">
                        {site.purpose}
                    </p>
                    <SocialLinks />
                </div>

                <nav aria-label="Footer">
                    <h2 className="text-lg">Explore</h2>
                    <ul className="mt-3 flex flex-col gap-2 text-sm">
                        {navigation.map((item) => (
                            <li key={item.href}>
                                <Link
                                    href={item.href}
                                    className="text-slate-ink transition-colors hover:text-navy"
                                >
                                    {item.title}
                                </Link>
                            </li>
                        ))}
                        <li>
                            <Link
                                href="/apply"
                                className="text-slate-ink transition-colors hover:text-navy"
                            >
                                Become a Member
                            </Link>
                        </li>
                    </ul>
                </nav>

                <div>
                    <h2 className="text-lg">Visit &amp; Contact</h2>
                    <ul className="mt-3 flex flex-col gap-3 text-sm text-slate-ink">
                        <li className="flex gap-3">
                            <MapPin className="mt-0.5 size-4 shrink-0 text-gold" aria-hidden="true" />
                            <span>
                                {site.address.line1}, {site.address.city},{' '}
                                {site.address.region}, {site.address.country},{' '}
                                {site.address.postcode}
                            </span>
                        </li>
                        <li className="flex gap-3">
                            <Mail className="mt-0.5 size-4 shrink-0 text-gold" aria-hidden="true" />
                            <a
                                href={`mailto:${site.email}`}
                                className="transition-colors hover:text-navy"
                            >
                                {site.email}
                            </a>
                        </li>
                        <li className="flex gap-3">
                            <Phone className="mt-0.5 size-4 shrink-0 text-gold" aria-hidden="true" />
                            <a
                                href={site.phoneHref}
                                className="transition-colors hover:text-navy"
                            >
                                {site.phone}
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h2 className="text-lg">Prayer Updates</h2>
                    <p className="mt-3 mb-3 text-sm text-slate-ink">
                        Get prayer points and ministry updates in your inbox.
                    </p>
                    <NewsletterForm />
                </div>
            </div>

            <div className="border-t border-border px-4 py-4 sm:px-6">
                <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 text-xs text-slate-ink sm:flex-row">
                    <p>
                        © {year} {site.name} · Sunderland, United Kingdom
                    </p>
                    <div className="flex items-center gap-4">
                        <Link href="/privacy" className="hover:text-navy">
                            Privacy
                        </Link>
                        <Link href="/login" className="hover:text-navy">
                            Member Login
                        </Link>
                    </div>
                </div>
            </div>
        </footer>
    );
}
