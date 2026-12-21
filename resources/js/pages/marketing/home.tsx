import { Head, Link } from "@inertiajs/react";
import {
    ArrowRight,
    BookOpen,
    Footprints,
    HandHeart,
    HeartHandshake,
    Sparkles,
    Users,
} from "lucide-react";

import { Button } from "@/components/ui/button";
import { pillars, site } from "@/lib/site";

/** Icons paired with each ministry pillar, in the order defined in src/lib/site.ts. */
const pillarIcons = [BookOpen, Footprints, Users, HeartHandshake, HandHeart];

/** Bible story teasers previewed in the Kids Zone section. */
const stories = [
    {
        scripture: "1 Samuel 17",
        ages: "Ages 5-11",
        title: "David and the Five Smooth Stones",
        description:
            "See how faith in God gave young David the courage to face a giant with five smooth pebbles.",
        image: "/images/story-david.png",
    },
    {
        scripture: "Genesis 6-9",
        ages: "Ages 5-9",
        title: "Noah's Floating Ark & Rainbow",
        description:
            "Count the animals two by two and learn about God's bright rainbow promise in the sky.",
        image: "/images/story-noah.png",
    },
];

/** Public landing page: hero, Kids Zone, ministry pillars, and joining call to action. */
export default function Home() {
    return (
        <>
            <Head title={`${site.tagline}`} />

            {/* Hero: age badge, headline, dual call to action, and community illustration */}
            <section className="border-b-2 border-border bg-navy-soft">
                <div className="mx-auto flex max-w-4xl flex-col items-center px-4 py-14 text-center sm:px-6 lg:py-20">
                    <p className="inline-flex items-center gap-2 rounded-full border border-gold/50 bg-white px-4 py-1.5 font-mono text-xs tracking-wide text-gold-strong uppercase">
                        <Sparkles className="size-3.5" aria-hidden="true" />
                        Ages 5 to 16 · Sunderland &amp; Beyond
                    </p>
                    <h1 className="mt-6 text-4xl leading-tight text-navy sm:text-5xl lg:text-6xl">
                        {site.tagline}
                    </h1>
                    <p className="mt-5 max-w-2xl text-lg leading-relaxed text-slate-ink">
                        A safe, joyful place where children aged 5–16 discover
                        God&apos;s love through Bible stories, mentoring,
                        friendship, and prayer.
                    </p>
                    <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                        <Button
                            asChild
                            size="lg"
                            className="rounded-full bg-navy text-white hover:bg-navy-dark"
                        >
                            <Link href="/services">
                                Our Services
                                <ArrowRight className="size-4" />
                            </Link>
                        </Button>
                        <Button
                            asChild
                            size="lg"
                            variant="outline"
                            className="rounded-full border-navy bg-white text-navy hover:bg-cloud"
                        >
                            <Link href="/apply">Join Living Stones</Link>
                        </Button>
                    </div>
                </div>

                <div className="mx-auto max-w-6xl px-4 pb-16 sm:px-6">
                    <div className="relative overflow-hidden rounded-3xl border-2 border-border bg-white shadow-sm">
                        <img
                            src="/images/hero-children.png"
                            alt="Children gathered around an open Bible at Living Stones Ministry"
                            className="h-full w-full object-cover"
                            width={1200}
                            height={640}
                        />
                        <span className="absolute bottom-4 left-1/2 -translate-x-1/2 rounded-full bg-white/90 px-5 py-2 font-display text-sm text-navy shadow">
                            Reaching Our Community
                        </span>
                    </div>
                </div>
            </section>

            {/* Kids Zone: split heading with filter pills beside two featured Bible stories */}
            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
                <div className="grid gap-10 lg:grid-cols-[minmax(0,20rem)_1fr]">
                    <div>
                        <h2 className="text-3xl text-navy sm:text-4xl">
                            Kids Zone: Stories &amp; Activities
                        </h2>
                        <p className="mt-4 text-slate-ink">
                            Pick a Bible reflection or take on a memory verse
                            challenge for the week.
                        </p>
                        <div className="mt-6 flex flex-wrap gap-2">
                            <Link
                                href="/teachings"
                                className="rounded-full bg-navy px-4 py-2 text-sm font-medium text-white"
                            >
                                Bible Stories
                            </Link>
                            <Link
                                href="/teachings"
                                className="rounded-full border border-border bg-white px-4 py-2 text-sm font-medium text-navy transition-colors hover:bg-cloud"
                            >
                                Memory Verse Quiz
                            </Link>
                        </div>
                    </div>

                    <div className="grid gap-6 sm:grid-cols-2">
                        {stories.map((story) => (
                            <Link
                                key={story.title}
                                href="/teachings"
                                className="group overflow-hidden rounded-3xl border-2 border-border bg-white transition-shadow hover:shadow-lg focus-visible:ring-2 focus-visible:ring-navy focus-visible:outline-none"
                            >
                                <img
                                    src={story.image}
                                    alt=""
                                    className="h-40 w-full object-cover"
                                    width={600}
                                    height={200}
                                />
                                <div className="p-5">
                                    <p className="font-mono text-xs tracking-wide text-gold-strong uppercase">
                                        {story.scripture} · {story.ages}
                                    </p>
                                    <div className="mt-2 flex items-start justify-between gap-3">
                                        <h3 className="text-lg text-navy">
                                            {story.title}
                                        </h3>
                                        <ArrowRight
                                            className="mt-1 size-5 shrink-0 text-gold-strong transition-transform group-hover:translate-x-1"
                                            aria-hidden="true"
                                        />
                                    </div>
                                    <p className="mt-2 text-sm leading-relaxed text-slate-ink">
                                        {story.description}
                                    </p>
                                </div>
                            </Link>
                        ))}
                    </div>
                </div>
            </section>

            {/* Five ministry pillars: two wide tiles, then three thirds */}
            <section className="border-y-2 border-border bg-white">
                <div className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div className="max-w-2xl">
                            <h2 className="text-3xl text-navy sm:text-4xl">
                                How We Nurture Every Child
                            </h2>
                            <p className="mt-3 text-slate-ink">
                                From Sunday lessons to everyday life,
                                here&apos;s how we help children grow in faith
                                and character.
                            </p>
                        </div>
                        <Link
                            href="/services"
                            className="inline-flex items-center gap-2 text-sm font-medium text-navy hover:text-gold-strong"
                        >
                            Explore all services
                            <ArrowRight className="size-4" />
                        </Link>
                    </div>

                    <ul className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-6">
                        {pillars.map((pillar, index) => {
                            const Icon = pillarIcons[index];
                            // First two pillars are half-width; the rest share thirds.
                            const span =
                                index < 2 ? "lg:col-span-3" : "lg:col-span-2";

                            return (
                                <li
                                    key={pillar.title}
                                    className={`rounded-3xl border-2 border-border bg-mist p-6 ${span}`}
                                >
                                    <span className="flex size-11 items-center justify-center rounded-2xl bg-navy-soft text-navy">
                                        <Icon
                                            className="size-5"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <h3 className="mt-4 text-xl text-navy">
                                        {pillar.title}
                                    </h3>
                                    <p className="mt-2 text-sm leading-relaxed text-slate-ink">
                                        {pillar.description}
                                    </p>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            </section>

            {/* Closing call to action banner */}
            <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6">
                <div className="flex flex-col items-start gap-6 rounded-3xl bg-navy px-8 py-10 text-white sm:px-12 lg:flex-row lg:items-center lg:justify-between">
                    <div className="max-w-2xl">
                        <h2 className="text-3xl text-white sm:text-4xl">
                            Join Us in Raising a Godly Generation
                        </h2>
                        <p className="mt-3 leading-relaxed text-white/80">
                            Every prayer, every volunteer hour, and every family
                            who joins helps children across Sunderland and 20+
                            nations discover their divine purpose.
                        </p>
                    </div>
                    <Button
                        asChild
                        size="lg"
                        className="shrink-0 rounded-full border-2 border-gold bg-transparent text-white hover:bg-gold hover:text-navy-dark"
                    >
                        <Link href="/apply">
                            Become a Member
                            <ArrowRight className="size-4" />
                        </Link>
                    </Button>
                </div>
            </section>
        </>
    );
}
