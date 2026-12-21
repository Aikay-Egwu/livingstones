import { Search } from 'lucide-react';
import { useEffect, useRef } from 'react';

import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

/**
 * Search box with a leading icon.
 *
 * Pass `onSubmit` for server-side search: it fires automatically (debounced)
 * as the user stops typing. Omit `onSubmit` for client-side filtering of an
 * already-loaded list (the parent filters on every `onChange`).
 */
export function SearchInput({
    value,
    onChange,
    onSubmit,
    placeholder = 'Search…',
    className,
    delay = 300,
}: {
    value: string;
    onChange: (value: string) => void;
    onSubmit?: () => void;
    placeholder?: string;
    className?: string;
    /** Debounce delay in ms before the search auto-submits. */
    delay?: number;
}) {
    // Latest submit handler, read inside the timer so it never goes stale.
    const submit = useRef(onSubmit);
    submit.current = onSubmit;

    // Auto-submit after typing pauses, but not on the initial render.
    const mounted = useRef(false);
    useEffect(() => {
        if (!submit.current) {
            return;
        }
        if (!mounted.current) {
            mounted.current = true;
            return;
        }
        const timer = setTimeout(() => submit.current?.(), delay);
        return () => clearTimeout(timer);
    }, [value, delay]);

    return (
        <div className={cn('relative', className)}>
            <Search
                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <Input
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder={placeholder}
                aria-label={placeholder}
                className="pl-9"
            />
        </div>
    );
}
