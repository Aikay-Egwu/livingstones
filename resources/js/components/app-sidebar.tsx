import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CalendarDays,
    ClipboardList,
    CreditCard,
    Gauge,
    HeartHandshake,
    LayoutGrid,
    Mail,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

/** Navigation available to every signed-in member. */
const memberNavItems: NavItem[] = [
    { title: 'My Family', href: '/portal', icon: LayoutGrid },
    { title: 'My Children', href: '/portal/children', icon: Users },
    { title: 'Growth', href: '/portal/growth', icon: Gauge },
    { title: 'Membership', href: '/portal/membership', icon: CreditCard },
];

/** Administration tools shown only to staff and administrators. */
const adminNavItems: NavItem[] = [
    { title: 'Admin Overview', href: '/admin', icon: LayoutGrid },
    { title: 'Applications', href: '/admin/applications', icon: ClipboardList },
    { title: 'Members', href: '/admin/members', icon: Users },
    { title: 'Growth Tracker', href: '/admin/growth', icon: Gauge },
    { title: 'Teachings', href: '/admin/teachings', icon: BookOpen },
    { title: 'Events', href: '/admin/events', icon: CalendarDays },
    { title: 'Newsletter', href: '/admin/newsletter', icon: Mail },
];

export function AppSidebar() {
    const { auth } = usePage().props;
    const canManage = auth.user.role !== 'parent';

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/portal" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={memberNavItems} label="Member Portal" />
                {canManage && (
                    <NavMain items={adminNavItems} label="Administration" />
                )}
            </SidebarContent>

            <SidebarFooter>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton asChild>
                            <Link href="/" className="text-muted-foreground">
                                <HeartHandshake />
                                <span>Back to Website</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
