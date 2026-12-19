import { Head } from '@inertiajs/react';

import { PageHero } from '@/components/marketing/page-hero';
import { site } from '@/lib/site';

/** Sections summarising how the ministry handles personal data. */
const sections = [
    {
        title: 'Information We Collect',
        body: 'We collect the details you provide when you enrol a member or subscribe to our newsletter, including your name, contact details, and information about your child that is necessary for their care.',
    },
    {
        title: 'How We Use Your Information',
        body: 'Your information is used solely to deliver our ministry programmes, communicate important updates, and meet our safeguarding responsibilities. We never sell your data.',
    },
    {
        title: 'Data Protection',
        body: 'Personal data is stored securely and accessed only by vetted team members who need it to fulfil their role. We retain information only for as long as it is needed.',
    },
    {
        title: 'Your Rights',
        body: `You may request access to, correction of, or deletion of your personal data at any time by contacting us at ${site.email}.`,
    },
];

/** Privacy and data protection statement. */
export default function Privacy() {
    return (
        <>
            <Head title="Privacy" />

            <PageHero
                eyebrow="Your Data"
                title="Privacy & Data Protection"
                description="We are committed to protecting the privacy of every child, parent, and supporter we serve."
            />

            <section className="mx-auto max-w-3xl px-4 py-16 sm:px-6">
                <div className="space-y-6">
                    {sections.map((section) => (
                        <article
                            key={section.title}
                            className="rounded-3xl border-2 border-border bg-white p-6"
                        >
                            <h2 className="text-xl">{section.title}</h2>
                            <p className="mt-2 leading-relaxed text-slate-ink">
                                {section.body}
                            </p>
                        </article>
                    ))}
                </div>
            </section>
        </>
    );
}
