import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export function NavMain({
    items,
    label = 'Platform',
}: {
    items: NavItem[];
    label?: string;
}) {
    const { currentUrl } = useCurrentUrl();

    // Match a section and its detail pages, but never let "/admin" light up
    // for every route beneath it.
    const isActive = (href: NavItem['href']) => {
        const target = toUrl(href);

        return (
            currentUrl === target ||
            (target !== '/admin' &&
                target !== '/portal' &&
                currentUrl.startsWith(`${target}/`))
        );
    };

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel className="font-mono text-[10px] font-normal tracking-[0.16em] text-slate-ink uppercase">
                {label}
            </SidebarGroupLabel>
            <SidebarMenu>
                {items.map((item) => {
                    const active = isActive(item.href);

                    return (
                        <SidebarMenuItem key={item.title}>
                            <SidebarMenuButton
                                asChild
                                isActive={active}
                                tooltip={{ children: item.title }}
                                className={cn(
                                    'rounded-lg',
                                    active &&
                                        'bg-navy-soft text-navy data-[active=true]:bg-navy-soft data-[active=true]:text-navy',
                                )}
                            >
                                <Link
                                    href={item.href}
                                    prefetch
                                    aria-current={active ? 'page' : undefined}
                                >
                                    {item.icon && <item.icon />}
                                    <span>{item.title}</span>
                                    {active && (
                                        <span
                                            aria-hidden="true"
                                            className="ml-auto size-1.5 shrink-0 rounded-full bg-gold group-data-[collapsible=icon]:hidden"
                                        />
                                    )}
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
