/**
 * Single source of truth for Living Stones Ministry public site details.
 * Update the social profile URLs below with the ministry's official pages.
 */
export const site = {
    name: 'Living Stones Ministry',
    shortName: 'Living Stones',
    tagline: 'Raising Kings and Priests for Christ',
    vision: 'The primary objective of LIVINGSTONES is to raise godly and wholesome children for the Kingdom agenda.',
    purpose:
        'To be a nurturing force that empowers toddlers and young children as well as teenagers through teaching, discipleship, mentoring, and intercession thereby providing guidance for them as they discover God early in life and unlock their divine purposes.',
    email: 'info@livingstoneministry.co.uk',
    phone: '07752597317',
    phoneHref: 'tel:+447752597317',
    address: {
        line1: '47 – 49 Hylton Road',
        city: 'Sunderland',
        region: 'Tyne And Wear',
        country: 'United Kingdom',
        postcode: 'SR4 7AF',
    },
    addressText:
        '47 – 49 Hylton Road, Sunderland, Tyne And Wear, United Kingdom, SR4 7AF',
    /** Ministry-eligible age range as stated by the organisation. */
    ageRange: '3 to 16 years old',
    social: {
        youtube: 'https://www.youtube.com/@LivingstonesMinistry',
        instagram: 'https://www.instagram.com/livingstoneministry',
    },
} as const;

/** Primary marketing navigation shown in the site header and mobile menu. */
export const navigation = [
    { title: 'Home', href: '/' },
    { title: 'About', href: '/about' },
    { title: 'Services', href: '/services' },
    { title: 'Teachings', href: '/teachings' },
    { title: 'Events', href: '/events' },
    { title: 'Contact', href: '/contact' },
] as const;

/** The five ministry pillars that shape every programme we run. */
export const pillars = [
    {
        title: 'Teaching',
        description:
            'Clear, story-led Bible lessons children can understand and live out.',
    },
    {
        title: 'Discipleship',
        description:
            'Building daily habits of prayer, worship, and walking with Jesus.',
    },
    {
        title: 'Mentoring',
        description:
            'Vetted godly role models guiding character, gifts, and life choices.',
    },
    {
        title: 'Encouragement',
        description:
            'Speaking life, hope, and identity in Christ over every child.',
    },
    {
        title: 'Intercession',
        description:
            'Standing in prayer for every child, family, and school we reach.',
    },
] as const;

/** Age groups used by the enrolment form and matching backend validation. */
export const ageGroups = [
    { value: '3-4', label: 'Ages 3–4' },
    { value: '5-8', label: 'Ages 5–8' },
    { value: '9-12', label: 'Ages 9–12' },
    { value: '13-16', label: 'Ages 13–16' },
] as const;

/** Giving commitments offered during enrolment. */
export const commitments = [
    { value: 'monthly', label: 'Monthly standing order / direct debit' },
    { value: 'quarterly', label: 'Quarterly standing order / direct debit' },
    { value: 'yearly', label: 'Yearly standing order / direct debit' },
] as const;
