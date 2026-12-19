import { cn } from '@/lib/utils';

/**
 * Consistent intro banner used across the public marketing pages.
 * Renders an optional eyebrow label, page title, and supporting copy.
 */
export function PageHero({
    eyebrow,
    title,
    description,
    children,
    className,
}: {
    eyebrow?: string;
    title: string;
    description?: string;
    children?: React.ReactNode;
    className?: string;
}) {
    return (
        <section
            className={cn(
                'border-b-2 border-border bg-navy text-white',
                className,
            )}
        >
            <div className="mx-auto max-w-4xl px-4 py-14 text-center sm:px-6 sm:py-20">
                {eyebrow && (
                    <p className="font-mono text-xs tracking-widest text-gold uppercase">
                        {eyebrow}
                    </p>
                )}
                <h1 className="mt-3 text-4xl text-white sm:text-5xl">
                    {title}
                </h1>
                {description && (
                    <p className="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-white/80">
                        {description}
                    </p>
                )}
                {children && <div className="mt-6">{children}</div>}
            </div>
        </section>
    );
}
