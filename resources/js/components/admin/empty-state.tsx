import type { ComponentType, ReactNode } from 'react';

import { cn } from '@/lib/utils';

/**
 * Dashed paper panel for an empty admin list. Always pairs a plain heading
 * with a sentence that says what will appear here, so an empty screen still
 * teaches the workflow instead of just reading "nothing here".
 */
export function AdminEmptyState({
    icon: Icon,
    title,
    description,
    action,
    className,
}: {
    icon?: ComponentType<{ className?: string }>;
    title: string;
    description?: ReactNode;
    action?: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-border bg-cloud/60 px-5 py-9 text-center',
                className,
            )}
        >
            {Icon && (
                <span
                    aria-hidden="true"
                    className="flex size-11 items-center justify-center rounded-full bg-navy-soft text-navy"
                >
                    <Icon className="size-5" />
                </span>
            )}
            <p className="font-display text-xl leading-tight text-navy">
                {title}
            </p>
            {description && (
                <p className="max-w-sm text-sm text-slate-ink">{description}</p>
            )}
            {action && <div className="mt-2">{action}</div>}
        </div>
    );
}
