import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

import { PageHero } from '@/components/marketing/page-hero';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { pillars } from '@/lib/site';

/** Extended detail for each of the five ministry pillars. */
const pillarDetail = [
    'Story-led Bible teaching that makes scripture clear and memorable for children of every age.',
    'Helping children build daily habits of prayer, worship, and reading God\u2019s word for themselves.',
    'Pairing children with vetted, godly role models who guide character, gifts, and life choices.',
    'Speaking life, hope, and identity in Christ over every child, family, and school we reach.',
    'Standing in prayer for every child entrusted to us and for the communities we serve.',
];

/** Services page describing how the ministry shapes devoted followers of Christ. */
export default function Services() {
    const [active, setActive] = useState(0);
    const current = pillars[active];

    return (
        <>
            <Head title="Our Services" />

            <PageHero
                eyebrow="What We Do"
                title="Five Ways We Shape Devoted Followers of Christ"
                description="Our programmes are built around teaching, discipleship, mentoring, encouragement, and intercession."
            />

            {/* Pillar tabs */}
            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
                <div
                    role="tablist"
                    aria-label="Ministry pillars"
                    className="flex flex-wrap gap-2"
                >
                    {pillars.map((pillar, index) => (
                        <button
                            key={pillar.title}
                            role="tab"
                            type="button"
                            id={`pillar-tab-${index}`}
                            aria-selected={active === index}
                            aria-controls="pillar-panel"
                            onClick={() => setActive(index)}
                            className={cn(
                                'rounded-full border-2 px-5 py-2 text-sm font-medium transition-colors',
                                active === index
                                    ? 'border-navy bg-navy text-white'
                                    : 'border-border bg-white text-slate-ink hover:border-navy',
                            )}
                        >
                            {pillar.title}
                        </button>
                    ))}
                </div>

                <div
                    role="tabpanel"
                    id="pillar-panel"
                    aria-labelledby={`pillar-tab-${active}`}
                    className="mt-8 grid gap-8 rounded-3xl border-2 border-border bg-white p-8 lg:grid-cols-2 lg:p-12"
                >
                    <div>
                        <h2 className="text-3xl">{current.title}</h2>
                        <p className="mt-4 text-lg leading-relaxed text-slate-ink">
                            {pillarDetail[active]}
                        </p>
                        <Button
                            asChild
                            className="mt-6 rounded-full bg-navy text-white hover:bg-navy-dark"
                        >
                            <Link href="/apply">Join This Programme</Link>
                        </Button>
                    </div>
                    <div className="rounded-3xl bg-navy-soft p-8">
                        <p className="font-mono text-xs tracking-widest text-gold-strong uppercase">
                            In practice
                        </p>
                        <p className="mt-3 leading-relaxed text-ink">
                            {current.description}
                        </p>
                    </div>
                </div>
            </section>

            {/* Partner with us */}
            <section className="border-t-2 border-border bg-white">
                <div className="mx-auto max-w-3xl px-4 py-16 text-center sm:px-6">
                    <h2 className="text-3xl sm:text-4xl">Partner With Us</h2>
                    <p className="mt-4 text-slate-ink">
                        Whether you are a parent, a volunteer, or a supporter,
                        there is a place for you in raising this generation.
                    </p>
                    <div className="mt-6 flex flex-wrap justify-center gap-3">
                        <Button
                            asChild
                            size="lg"
                            className="rounded-full bg-gold text-navy-dark hover:bg-gold/90"
                        >
                            <Link href="/apply">Enrol a Child</Link>
                        </Button>
                        <Button
                            asChild
                            size="lg"
                            variant="outline"
                            className="rounded-full"
                        >
                            <Link href="/contact">Get in Touch</Link>
                        </Button>
                    </div>
                </div>
            </section>
        </>
    );
}
