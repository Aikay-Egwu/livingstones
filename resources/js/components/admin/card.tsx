import * as React from 'react';

import { cn } from '@/lib/utils';

/**
 * Working-surface card for the admin console. Mirrors the shadcn Card API so
 * pages can swap it in without changing their structure, while carrying the
 * Living Stones paper treatment: a 1px line border, a quiet paper lift, and a
 * Boogaloo heading marked with a small sunlit pebble.
 */
function Card({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="card"
            className={cn(
                'admin-card flex flex-col gap-4 rounded-xl border border-border bg-card py-5 text-card-foreground shadow-[0_1px_3px_0_rgba(0,0,0,0.10),0_1px_2px_-1px_rgba(0,0,0,0.10)]',
                className,
            )}
            {...props}
        />
    );
}

function CardHeader({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="card-header"
            className={cn('flex flex-col gap-1.5 px-5', className)}
            {...props}
        />
    );
}

function CardTitle({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="card-title"
            className={cn(
                'flex items-center gap-2 font-display text-[1.35rem] leading-tight text-navy',
                'before:size-1.5 before:shrink-0 before:rounded-full before:bg-gold before:content-[""]',
                className,
            )}
            {...props}
        />
    );
}

function CardDescription({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="card-description"
            className={cn('text-sm leading-relaxed text-slate-ink', className)}
            {...props}
        />
    );
}

function CardContent({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="card-content"
            className={cn('px-5', className)}
            {...props}
        />
    );
}

function CardFooter({ className, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="card-footer"
            className={cn('flex items-center px-5', className)}
            {...props}
        />
    );
}

export {
    Card,
    CardHeader,
    CardFooter,
    CardTitle,
    CardDescription,
    CardContent,
};
