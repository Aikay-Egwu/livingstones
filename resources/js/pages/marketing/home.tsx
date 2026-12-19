import { Head, Link } from '@inertiajs/react';
import { ArrowRight, BookOpen, HeartHandshake, Users } from 'lucide-react';

import { NewsletterForm } from '@/components/marketing/newsletter-form';
import { SocialLinks } from '@/components/marketing/social-links';
import { Button } from '@/components/ui/button';
import { pillars, site } from '@/lib/site';

/** Ministry mission highlights shown as stat cards under the hero. */
const highlights = [
    { icon: Users, label: 'Ages', value: site.ageRange },
    { icon: BookOpen, label: 'Weekly', value: 'Bible Teaching' },
    { icon: HeartHandshake, label: 'Vetted', value: 'Safe Team' },
];

/** Public landing page introducing the ministry, pillars, and call to action. */
export default function Home() {
    return (
        <>
            <Head title={`${site.tagline}`} />

            {/* Hero */}
            <section className="bg-navy text-white">
                <div className="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:py-20">
                    <div>
                        <p className="font-mono text-xs tracking-widest text-gold uppercase">
                            Living Stones Ministry · Sunderland
                        </p>
                        <h1 className="mt-4 text-4xl text-white sm:text-5xl lg:text-6xl">
                            {site.tagline}
                        </h1>
                        <p className="mt-5 max-w-xl text-lg leading-relaxed text-white/80">
                            {site.purpose}
                        </p>
                        <div className="mt-8 flex flex-wrap items-center gap-3">
                            <Button
                                asChild
                                size="lg"
                                className="rounded-full bg-gold text-navy-dark hover:bg-gold/90"
                            >
                                <Link href="/apply">
                                    Become a Member
                                    <ArrowRight className="size-4" />
                                </Link>
                            </Button>
                            <Button
                                asChild
                                size="lg"
                                variant="outline"
                                className="rounded-full border-white/40 bg-transparent text-white hover:bg-white/10 hover:text-white"
                            >
                                <Link href="/teachings">Explore Teachings</Link>
                            </Button>
                        </div>
                        <SocialLinks variant="onDark" className="mt-8" />
                    </div>

                    <div className="relative">
                        <img
                            src="/images/hero-children.png"
                            alt="Children worshipping and learning together at Living Stones Ministry"
                            className="w-full rounded-3xl border-2 border-white/20 object-cover shadow-xl"
                            width={640}
                            height={480}
                        />
                    </div>
                </div>
            </section>

            {/* Highlights */}
            <section className="border-b-2 border-border bg-white">
                <div className="mx-auto grid max-w-7xl gap-4 px-4 py-8 sm:grid-cols-3 sm:px-6">
                    {highlights.map(({ icon: Icon, label, value }) => (
                        <div key={label} className="flex items-center gap-4">
                            <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-navy-soft text-navy">
                                <Icon className="size-6" aria-hidden="true" />
                            </span>
                            <div>
                                <p className="font-mono text-xs tracking-widest text-slate-ink uppercase">
                                    {label}
                                </p>
                                <p className="text-lg font-medium text-ink">
                                    {value}
                                </p>
                            </div>
                        </div>
                    ))}
                </div>
            </section>

            {/* Five pillars */}
            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
                <div className="max-w-2xl">
                    <p className="font-mono text-xs tracking-widest text-gold-strong uppercase">
                        Our Approach
                    </p>
                    <h2 className="mt-3 text-3xl sm:text-4xl">
                        How We Nurture Every Child
                    </h2>
                    <p className="mt-3 text-slate-ink">
                        Every programme is built on five biblical pillars that
                        shape children into devoted followers of Christ.
                    </p>
                </div>

                <ul className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {pillars.map((pillar, index) => (
                        <li
                            key={pillar.title}
                            className="rounded-3xl border-2 border-border bg-white p-6 transition-shadow hover:shadow-lg"
                        >
                            <span className="font-mono text-sm text-gold-strong">
                                {String(index + 1).padStart(2, '0')}
                            </span>
                            <h3 className="mt-3 text-xl">{pillar.title}</h3>
                            <p className="mt-2 text-sm leading-relaxed text-slate-ink">
                                {pillar.description}
                            </p>
                        </li>
                    ))}
                </ul>
            </section>

            {/* Kids Zone preview */}
            <section className="border-y-2 border-border bg-navy-soft">
                <div className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div className="max-w-xl">
                            <p className="font-mono text-xs tracking-widest text-gold-strong uppercase">
                                Kids Zone
                            </p>
                            <h2 className="mt-3 text-3xl sm:text-4xl">
                                Stories &amp; Activities
                            </h2>
                            <p className="mt-3 text-slate-ink">
                                Engaging Bible stories and activities that help
                                children discover God&apos;s truth for
                                themselves.
                            </p>
                        </div>
                        <Button
                            asChild
                            variant="outline"
                            className="rounded-full border-navy text-navy hover:bg-navy hover:text-white"
                        >
                            <Link href="/teachings">
                                View All Teachings
                                <ArrowRight className="size-4" />
                            </Link>
                        </Button>
                    </div>

                    <div className="mt-10 grid gap-6 sm:grid-cols-2">
                        {[
                            {
                                title: 'David and the Five Smooth Stones',
                                scripture: '1 Samuel 17',
                                image: '/images/story-david.png',
                            },
                            {
                                title: "Noah's Floating Ark",
                                scripture: 'Genesis 6–9',
                                image: '/images/story-noah.png',
                            },
                        ].map((story) => (
                            <article
                                key={story.title}
                                className="overflow-hidden rounded-3xl border-2 border-border bg-white"
                            >
                                <img
                                    src={story.image}
                                    alt=""
                                    className="h-48 w-full object-cover"
                                    width={600}
                                    height={200}
                                />
                                <div className="p-6">
                                    <p className="font-mono text-xs tracking-widest text-slate-ink uppercase">
                                        {story.scripture}
                                    </p>
                                    <h3 className="mt-2 text-xl">
                                        {story.title}
                                    </h3>
                                    <Link
                                        href="/teachings"
                                        className="mt-4 inline-flex items-center gap-2 text-sm font-medium text-navy hover:text-gold-strong"
                                    >
                                        Read the story
                                        <ArrowRight className="size-4" />
                                    </Link>
                                </div>
                            </article>
                        ))}
                    </div>
                </div>
            </section>

            {/* Closing call to action */}
            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
                <div className="grid gap-8 rounded-3xl border-2 border-border bg-white p-8 lg:grid-cols-2 lg:p-12">
                    <div>
                        <h2 className="text-3xl sm:text-4xl">
                            Join Us in Raising a Godly Generation
                        </h2>
                        <p className="mt-4 text-slate-ink">
                            Enrol your child, partner with us in prayer, and
                            stay connected through our monthly newsletter.
                        </p>
                        <div className="mt-6 flex flex-wrap gap-3">
                            <Button
                                asChild
                                size="lg"
                                className="rounded-full bg-navy text-white hover:bg-navy-dark"
                            >
                                <Link href="/apply">Start an Application</Link>
                            </Button>
                            <Button
                                asChild
                                size="lg"
                                variant="outline"
                                className="rounded-full"
                            >
                                <Link href="/contact">Talk to Us</Link>
                            </Button>
                        </div>
                    </div>
                    <div className="rounded-3xl bg-cloud p-6">
                        <h3 className="text-xl">Prayer Updates</h3>
                        <p className="mt-2 mb-4 text-sm text-slate-ink">
                            Receive monthly prayer points and ministry news.
                        </p>
                        <NewsletterForm />
                    </div>
                </div>
            </section>
        </>
    );
}
