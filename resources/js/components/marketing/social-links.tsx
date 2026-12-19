import { Instagram, Youtube } from 'lucide-react';

import { site } from '@/lib/site';
import { cn } from '@/lib/utils';

/**
 * Accessible links to the ministry's YouTube and Instagram pages.
 * Rendered in the header, footer, and contact section.
 */
export function SocialLinks({
    className,
    variant = 'default',
}: {
    className?: string;
    variant?: 'default' | 'onDark';
}) {
    const items = [
        {
            href: site.social.youtube,
            label: `${site.name} on YouTube`,
            icon: Youtube,
        },
        {
            href: site.social.instagram,
            label: `${site.name} on Instagram`,
            icon: Instagram,
        },
    ];

    return (
        <ul className={cn('flex items-center gap-2', className)}>
            {items.map(({ href, label, icon: Icon }) => (
                <li key={href}>
                    <a
                        href={href}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label={label}
                        className={cn(
                            'inline-flex size-9 items-center justify-center rounded-full border transition-colors',
                            'focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                            variant === 'onDark'
                                ? 'border-white/30 text-white hover:bg-white/10'
                                : 'border-border text-navy hover:bg-navy hover:text-white',
                        )}
                    >
                        <Icon className="size-4" aria-hidden="true" />
                    </a>
                </li>
            ))}
        </ul>
    );
}
