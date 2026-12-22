import { Head, Link, router, usePage } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';

import { Pagination } from '@/components/admin/pagination';
import { Badge } from '@/components/admin/badge';
import { AdminPageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/admin/card';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types';

/** Human-readable labels for account roles. */
const roleLabels: Record<Member['role'], string> = {
    parent: 'Parent',
    staff: 'Staff',
    admin: 'Administrator',
};

/** A member row in the directory. */
type Member = {
    id: number;
    name: string;
    email: string;
    role: 'parent' | 'staff' | 'admin';
    location: string | null;
    whatsapp: string | null;
    children_count: number;
    growth_records_count: number;
    joined_at: string;
};

/** Props supplied by the admin member controller. */
type PageProps = {
    members: Paginated<Member>;
    filters: { search: string; role: Member['role'] | null };
};

/** Searchable directory of members and their families. */
export default function AdminMembers() {
    const { members, filters } = usePage<PageProps>().props;
    const [search, setSearch] = useState(filters.search);
    const [role, setRole] = useState<Member['role'] | ''>(filters.role ?? '');

    /** Re-query the directory with the current search term. */
    function submit(event: React.FormEvent) {
        event.preventDefault();

        const params: Record<string, string> = {};
        if (search.trim()) params.search = search.trim();
        if (role) params.role = role;

        router.get('/admin/members', params, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title="Members" />

            <div className="admin-page">
                <AdminPageHeader
                    title="Members"
                    description="Every account registered on the platform."
                />

                <form
                    onSubmit={submit}
                    className="flex max-w-2xl flex-col gap-2 sm:flex-row"
                >
                    <Input
                        className="sm:flex-1"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search name, email, or location"
                        aria-label="Search members"
                    />
                    <select
                        value={role}
                        onChange={(e) =>
                            setRole(e.target.value as Member['role'] | '')
                        }
                        aria-label="Filter members by role"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        <option value="">All roles</option>
                        {(
                            Object.entries(roleLabels) as [
                                Member['role'],
                                string,
                            ][]
                        ).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="outline">
                        <Search className="size-4" />
                        Search
                    </Button>
                </form>

                <Card>
                    <CardHeader>
                        <CardTitle>{members.total} members</CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-left text-muted-foreground">
                                    <th className="py-2 pr-4 font-medium">
                                        Name
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Role
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Location
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Children
                                    </th>
                                    <th className="py-2 pr-4 font-medium">
                                        Growth records
                                    </th>
                                    <th className="py-2 font-medium">Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                {members.data.map((member) => (
                                    <tr
                                        key={member.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="py-3 pr-4">
                                            <Link
                                                href={`/admin/members/${member.id}`}
                                                className="font-medium hover:underline"
                                            >
                                                {member.name}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                {member.email}
                                            </div>
                                        </td>
                                        <td className="py-3 pr-4">
                                            <Badge variant="secondary">
                                                {roleLabels[member.role]}
                                            </Badge>
                                        </td>
                                        <td className="py-3 pr-4">
                                            {member.location ?? '—'}
                                        </td>
                                        <td className="py-3 pr-4">
                                            {member.children_count}
                                        </td>
                                        <td className="py-3 pr-4">
                                            {member.growth_records_count}
                                        </td>
                                        <td className="py-3">
                                            {member.joined_at}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>

                <Pagination paginator={members} />
            </div>
        </>
    );
}

AdminMembers.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Members', href: '/admin/members' },
    ],
};
