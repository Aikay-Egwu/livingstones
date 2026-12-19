import { Head } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';

import { PageHero } from '@/components/marketing/page-hero';
import { ageGroups, pillars, site } from '@/lib/site';

/** Official statements shown in the organisational overview. */
const statements = [
    {
        title: 'Our Vision',
        body: 'To raise kings and priests for Christ — a generation of children who know God, love His word, and live with purpose.',
    },
    {
        title: 'Our Mission',
        body: site.purpose,
    },
    {
        title: 'Primary Objective',
        body: 'To teach, disciple, mentor, encourage, and intercede for every child entrusted to us, partnering with families across Sunderland.',
    },
];

/** Public overview of the ministry's vision, mission, values, and eligibility. */
export default function About() {
    return (
        <>
            <Head title="About Us" />

            <PageHero
                eyebrow="About Living Stones"
                title="Who We Are"
                description="Living Stones Ministry is a UK children's ministry based in Sunderland, dedicated to shaping young lives through the love and truth of Jesus Christ."
            />

            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
                <div className="grid gap-8 lg:grid-cols-3">
                    {statements.map((statement) => (
                        <article
                            key={statement.title}
                            className="rounded-3xl border-2 border-border bg-white p-8"
                        >
                            <h2 className="text-2xl">{statement.title}</h2>
                            <p className="mt-3 leading-relaxed text-slate-ink">
                                {statement.body}
                            </p>
                        </article>
                    ))}
                </div>
            </section>

            {/* Eligibility */}
            <section className="border-y-2 border-border bg-navy-soft">
                <div className="mx-auto grid max-w-7xl items-center gap-10 px-4 py-16 sm:px-6 lg:grid-cols-2">
                    <img
                        src="/images/about-mentor.png"
                        alt="A mentor guiding children in a group session"
                        className="w-full rounded-3xl border-2 border-border object-cover"
                        width={640}
                        height={480}
                    />
                    <div>
                        <p className="font-mono text-xs tracking-widest text-gold-strong uppercase">
                            Who Can Join
                        </p>
                        <h2 className="mt-3 text-3xl sm:text-4xl">
                            Open to {site.ageRange}
                        </h2>
                        <p className="mt-3 text-slate-ink">
                            We welcome children across three age groups, each
                            with teaching tailored to their stage of
                            development.
                        </p>
                        <ul className="mt-6 space-y-3">
                            {ageGroups.map((group) => (
                                <li
                                    key={group.value}
                                    className="flex items-center gap-3 rounded-2xl border-2 border-border bg-white px-5 py-3"
                                >
                                    <CheckCircle2
                                        className="size-5 shrink-0 text-gold"
                                        aria-hidden="true"
                                    />
                                    <span className="font-medium text-ink">
                                        {group.label}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>
            </section>

            {/* Values */}
            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
                <h2 className="text-3xl sm:text-4xl">What We Stand For</h2>
                <ul className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {pillars.map((pillar) => (
                        <li
                            key={pillar.title}
                            className="rounded-3xl border-2 border-border bg-white p-6"
                        >
                            <h3 className="text-xl">{pillar.title}</h3>
                            <p className="mt-2 text-sm leading-relaxed text-slate-ink">
                                {pillar.description}
                            </p>
                        </li>
                    ))}
                </ul>
            </section>

            <section className="border-t-2 border-border bg-white">
                <div className="mx-auto max-w-3xl px-4 py-16 text-center sm:px-6">
                    <blockquote className="text-2xl leading-relaxed text-ink italic sm:text-3xl">
                        &ldquo;Your children are not your children. They are the
                        sons and daughters of Life&apos;s longing for
                        itself.&rdquo;
                    </blockquote>
                    <p className="mt-4 font-mono text-sm tracking-widest text-slate-ink uppercase">
                        — Kahlil Gibran
                    </p>
                </div>
            </section>
        </>
    );
}
