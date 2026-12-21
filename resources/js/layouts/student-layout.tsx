import { Link, usePage } from '@inertiajs/react';
import { BookOpen, ListChecks, LogOut } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';

/**
 * Minimal shell for the student area: a top bar with the student's name,
 * section links, and a logout control.
 */
export default function StudentLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const { auth } = usePage().props;

    return (
        <div className="flex min-h-svh flex-col bg-background">
            <header className="border-b">
                <div className="mx-auto flex w-full max-w-4xl flex-wrap items-center justify-between gap-3 p-4">
                    <Link
                        href="/student"
                        className="flex items-center gap-2 font-medium"
                    >
                        <AppLogoIcon className="size-6" />
                        <span>{auth.child?.name ?? 'Student'}</span>
                    </Link>

                    <nav className="flex items-center gap-1 text-sm">
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/student">
                                <BookOpen className="size-4" />
                                Teachings
                            </Link>
                        </Button>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/student/tracker">
                                <ListChecks className="size-4" />
                                Habits
                            </Link>
                        </Button>
                        <Button variant="ghost" size="sm" asChild>
                            <Link href="/student/logout" method="post" as="button">
                                <LogOut className="size-4" />
                                Log out
                            </Link>
                        </Button>
                    </nav>
                </div>
            </header>

            <main className="mx-auto w-full max-w-4xl flex-1 p-4">
                {children}
            </main>
        </div>
    );
}
