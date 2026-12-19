import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { useState } from 'react';

import { SocialLinks } from '@/components/marketing/social-links';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { navigation, site } from '@/lib/site';
import { cn } from '@/lib/utils';

/** Sticky marketing header: logo, pill navigation, social links, and mobile menu. */
export function SiteHeader() {
    const { url } = usePage();
    const [open, setOpen] = useState(false);

    const isActive = (href: string) =>
        href === '/' ? url === '/' : url.startsWith(href);

    return (
        <header className="sticky top-0 z-50 border-b-2 border-border bg-white/95 backdrop-blur">
            <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
                <Link
                    href="/"
                    className="flex shrink-0 items-center"
                    aria-label={`${site.name} home`}
                >
                    <img
                        src="/images/logo.png"
                        alt=""
                        className="h-9 w-auto"
                        width={134}
                        height={40}
                    />
                </Link>

                <nav aria-label="Primary" className="hidden lg:block">
                    <ul className="flex items-center gap-1 rounded-full border border-border bg-cloud p-1">
                        {navigation.map((item) => (
                            <li key={item.href}>
                                <Link
                                    href={item.href}
                                    aria-current={
                                        isActive(item.href) ? 'page' : undefined
                                    }
                                    className={cn(
                                        'inline-flex rounded-full px-5 py-2 text-sm font-medium transition-colors',
                                        isActive(item.href)
                                            ? 'bg-navy text-white'
                                            : 'text-slate-ink hover:text-navy',
                                    )}
                                >
                                    {item.title}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </nav>

                <div className="flex items-center gap-2">
                    <SocialLinks className="hidden sm:flex" />
                    <Button
                        asChild
                        className="hidden rounded-full bg-navy px-5 text-white hover:bg-navy-dark sm:inline-flex"
                    >
                        <Link href="/apply">Become a Member</Link>
                    </Button>

                    <Sheet open={open} onOpenChange={setOpen}>
                        <SheetTrigger asChild>
                            <Button
                                variant="outline"
                                size="icon"
                                className="rounded-full lg:hidden"
                                aria-label="Open navigation menu"
                            >
                                <Menu className="size-5" />
                            </Button>
                        </SheetTrigger>
                        <SheetContent side="right" className="w-80 p-0">
                            <SheetHeader className="border-b border-border p-4">
                                <SheetTitle className="sr-only">
                                    Site navigation
                                </SheetTitle>
                                <img
                                    src="/images/logo.png"
                                    alt={site.name}
                                    className="h-8 w-auto"
                                />
                            </SheetHeader>
                            <nav aria-label="Mobile" className="p-4">
                                <ul className="flex flex-col gap-1">
                                    {navigation.map((item) => (
                                        <li key={item.href}>
                                            <Link
                                                href={item.href}
                                                onClick={() => setOpen(false)}
                                                aria-current={
                                                    isActive(item.href)
                                                        ? 'page'
                                                        : undefined
                                                }
                                                className={cn(
                                                    'block rounded-xl px-4 py-3 text-base font-medium transition-colors',
                                                    isActive(item.href)
                                                        ? 'bg-navy text-white'
                                                        : 'text-slate-ink hover:bg-cloud',
                                                )}
                                            >
                                                {item.title}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                                <Button
                                    asChild
                                    className="mt-4 w-full rounded-full bg-gold text-navy-dark hover:bg-gold/90"
                                >
                                    <Link
                                        href="/apply"
                                        onClick={() => setOpen(false)}
                                    >
                                        Become a Member
                                    </Link>
                                </Button>
                                <SocialLinks className="mt-4 justify-center" />
                            </nav>
                        </SheetContent>
                    </Sheet>
                </div>
            </div>
        </header>
    );
}
