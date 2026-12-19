import { Link } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

/** Previous/next controls for a Laravel paginator. */
export function Pagination({ paginator }: { paginator: Paginated<unknown> }) {
    // Nothing to page through when everything fits on one screen.
    if (paginator.last_page <= 1) {
        return null;
    }

    const previous = paginator.links[0];
    const next = paginator.links[paginator.links.length - 1];

    return (
        <div className="flex items-center justify-between gap-4">
            <span className="text-sm text-muted-foreground">
                Page {paginator.current_page} of {paginator.last_page} ·{' '}
                {paginator.total} total
            </span>
            <div className="flex gap-2">
                {previous.url ? (
                    <Button asChild variant="outline" size="sm">
                        <Link href={previous.url} preserveScroll>
                            Previous
                        </Link>
                    </Button>
                ) : (
                    <Button variant="outline" size="sm" disabled>
                        Previous
                    </Button>
                )}
                {next.url ? (
                    <Button asChild variant="outline" size="sm">
                        <Link href={next.url} preserveScroll>
                            Next
                        </Link>
                    </Button>
                ) : (
                    <Button variant="outline" size="sm" disabled>
                        Next
                    </Button>
                )}
            </div>
        </div>
    );
}
