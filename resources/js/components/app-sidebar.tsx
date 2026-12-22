import { Link, usePage } from '@inertiajs/react';
import {
    ArrowRightLeft,
    BookOpen,
    CalendarCheck,
    CalendarDays,
    ClipboardList,
    CreditCard,
    Gauge,
    GraduationCap,
    HeartHandshake,
    LayoutGrid,
    ListChecks,
    ListTodo,
    Mail,
    School,
    ShieldCheck,
    Users,
    Wallet,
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
    { title: 'Teachings', href: '/portal/teachings', icon: BookOpen },
    { title: 'Assessments', href: '/portal/assessments', icon: ListChecks },
    { title: 'Habit Tracker', href: '/portal/tracker', icon: CalendarCheck },
    { title: 'Growth', href: '/portal/growth', icon: Gauge },
    { title: 'Membership', href: '/portal/membership', icon: CreditCard },
    { title: 'Payments', href: '/portal/payments', icon: Wallet },
];

/** Administration tools shown only to staff and administrators. */
const adminNavItems: NavItem[] = [
    { title: 'Admin Overview', href: '/admin', icon: LayoutGrid },
    { title: 'Applications', href: '/admin/applications', icon: ClipboardList },
    { title: 'Members', href: '/admin/members', icon: Users },
    { title: 'Classes', href: '/admin/classes', icon: School },
    { title: 'Transitions', href: '/admin/transitions', icon: ArrowRightLeft },
    { title: 'Growth Tracker', href: '/admin/growth', icon: Gauge },
    {
        title: 'Habit Tracker',
        href: '/admin/habit-tracker',
        icon: CalendarCheck,
    },
    { title: 'Habits', href: '/admin/habits', icon: ListTodo },
    { title: 'Teachings', href: '/admin/teachings', icon: BookOpen },
    { title: 'Assessments', href: '/admin/assessments', icon: ListChecks },
    { title: 'Events', href: '/admin/events', icon: CalendarDays },
    { title: 'Newsletter', href: '/admin/newsletter', icon: Mail },
];

/** Tools restricted to administrators, such as team provisioning. */
const adminOnlyNavItems: NavItem[] = [
    { title: 'Team', href: '/admin/users', icon: ShieldCheck },
];

/** Financial reporting shown only to administrators. */
const paymentsNavItems: NavItem[] = [
    { title: 'Payments', href: '/admin/payments', icon: Wallet },
];

export function AppSidebar() {
    const { can } = usePage().props;
    // Student records live beside Members for administrators who can open them.
    const administrationNavItems = can.managePayments
        ? [
              ...adminNavItems.slice(0, 3),
              {
                  title: 'Students',
                  href: '/admin/students',
                  icon: GraduationCap,
              },
              ...adminNavItems.slice(3),
          ]
        : adminNavItems;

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
                {can.manageContent && (
                    <NavMain
                        items={administrationNavItems}
                        label="Administration"
                    />
                )}
                {can.manageAdmins && (
                    <NavMain items={adminOnlyNavItems} label="Administrator" />
                )}
                {can.managePayments && (
                    <NavMain items={paymentsNavItems} label="Finance" />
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
