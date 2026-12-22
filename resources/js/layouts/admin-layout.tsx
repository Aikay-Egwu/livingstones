import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

/**
 * Administration shell. Uses the shared sidebar layout and paints the working
 * ground with the Storybook paper-dot texture that identifies staff screens.
 */
export default function AdminLayout({
    breadcrumbs = [],
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
}) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <div className="admin-workspace">{children}</div>
        </AppLayout>
    );
}
