import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

/**
 * The admin chapter opener: a compact Storybook Blue band that carries the
 * page title, a plain-language description, and the page's primary actions.
 * Used once per admin screen so each route reads as a new chapter of the
 * ministry desk without competing with its working content.
 */
export function AdminPageHeader({
    title,
    description,
    actions,
    back,
    className,
}: {
    title: string;
    description?: ReactNode;
    actions?: ReactNode;
    back?: { href: string; label: string };
    className?: string;
}) {
    return (
        <header
            className={cn(
                'admin-band relative isolate overflow-hidden rounded-2xl border border-border bg-navy px-5 py-5 text-white shadow-[0_1px_3px_0_rgba(0,0,0,0.12)] sm:px-7 sm:py-6',
                'dark:bg-card',
                className,
            )}
        >
            <BandTexture />

            <div className="relative flex flex-col gap-3">
                {back && (
                    <Link
                        href={back.href}
                        className="inline-flex w-fit items-center gap-1.5 text-sm text-white/75 transition-colors hover:text-white focus-visible:ring-2 focus-visible:ring-white/60 focus-visible:outline-none dark:text-muted-foreground dark:hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        {back.label}
                    </Link>
                )}

                <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
                    <div className="max-w-2xl min-w-0">
                        <h1 className="font-display text-[2rem] leading-[1.05] tracking-tight text-white sm:text-[2.5rem] dark:text-foreground">
                            {title}
                        </h1>
                        {description && (
                            <p className="mt-2 max-w-xl text-sm leading-relaxed text-white/75 dark:text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>

                    {actions && (
                        <div className="flex flex-wrap items-center gap-2">
                            {actions}
                        </div>
                    )}
                </div>
            </div>
        </header>
    );
}

/**
 * Low-contrast paper dots and a small pile of smooth stones — a quiet nod to
 * the logo that stays out of the way of the task.
 */
function BandTexture() {
    return (
        <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 overflow-hidden rounded-[inherit]"
        >
            <div className="admin-band-dots absolute inset-0" />

            <span className="absolute -right-12 -bottom-16 size-56 rounded-full border border-white/10 dark:border-border" />
            <span className="absolute right-20 bottom-2 hidden size-20 rounded-[48%_52%_46%_54%] bg-white/6 sm:block dark:bg-muted" />
            <span className="absolute right-14 bottom-9 hidden size-14 rounded-[54%_46%_52%_48%] bg-gold/80 sm:block" />
            <span className="absolute right-36 bottom-7 hidden size-8 rounded-full bg-navy-soft/25 sm:block" />
        </div>
    );
}
