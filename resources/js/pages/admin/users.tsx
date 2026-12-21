import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Plus, Trash2, UserPlus } from 'lucide-react';
import { useState } from 'react';

import { Pagination } from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Paginated } from '@/types';

/** A provisionable team role. */
type TeamRole = 'staff' | 'admin';

/** A staff or administrator row. */
type Team = {
    id: number;
    name: string;
    email: string;
    role: TeamRole;
    role_label: string;
    invited_at: string | null;
};

/** A selectable role option. */
type RoleOption = { value: TeamRole; label: string };

/** Values captured by the invite form. */
type InviteForm = { name: string; email: string; role: TeamRole };

/** Props supplied by the user management controller. */
type PageProps = {
    teams: Paginated<Team>;
    filters: { role: string };
    roles: RoleOption[];
    errors: { member?: string; role?: string };
};

/** Administrator-only console for managing staff and other administrators. */
export default function AdminUsers() {
    const { teams, filters, roles, errors } = usePage<PageProps>().props;

    const [open, setOpen] = useState(false);
    const form = useForm<InviteForm>({ name: '', email: '', role: 'staff' });

    /** Send an invitation and close the dialog on success. */
    function submit(event: React.FormEvent) {
        event.preventDefault();

        form.post('/admin/users', {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });
    }

    /** Re-query the list when the role filter changes. */
    function filterByRole(role: string) {
        router.get('/admin/users', role === 'all' ? {} : { role }, {
            preserveState: true,
        });
    }

    /** Apply a role change for a team member. */
    function changeRole(member: Team, role: string) {
        router.patch(
            `/admin/users/${member.id}`,
            { role },
            { preserveScroll: true },
        );
    }

    /** Remove a team member after confirmation. */
    function remove(member: Team) {
        if (!confirm(`Remove ${member.name} from the team?`)) {
            return;
        }

        router.delete(`/admin/users/${member.id}`, { preserveScroll: true });
    }

    return (
        <>
            <Head title="Team" />

            <div className="flex flex-col gap-6 p-4">
                <UsersHeader onInvite={() => setOpen(true)} />

                {(errors.member || errors.role) && (
                    <p className="text-sm text-destructive">
                        {errors.member ?? errors.role}
                    </p>
                )}

                <RoleFilter
                    value={filters.role || 'all'}
                    roles={roles}
                    onChange={filterByRole}
                />

                <TeamTable
                    teams={teams}
                    roles={roles}
                    onChangeRole={changeRole}
                    onRemove={remove}
                />

                <Pagination paginator={teams} />
            </div>

            {/* Invite dialog */}
            <InviteDialog
                open={open}
                roles={roles}
                form={form}
                onOpenChange={setOpen}
                onSubmit={submit}
            />
        </>
    );
}

/** Page heading and the "Invite member" action. */
function UsersHeader({ onInvite }: { onInvite: () => void }) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 className="text-2xl font-semibold tracking-tight">
                    Team
                </h1>
                <p className="text-sm text-muted-foreground">
                    Invite staff and administrators, and manage their
                    access.
                </p>
            </div>
            <Button onClick={onInvite}>
                <UserPlus className="size-4" />
                Invite member
            </Button>
        </div>
    );
}

/** Role filter that re-queries the list on change. */
function RoleFilter({
    value,
    roles,
    onChange,
}: {
    value: string;
    roles: RoleOption[];
    onChange: (role: string) => void;
}) {
    return (
        <div className="flex max-w-xs flex-col gap-2">
            <Label htmlFor="role-filter">Filter by role</Label>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger id="role-filter">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">All roles</SelectItem>
                    {roles.map((role) => (
                        <SelectItem key={role.value} value={role.value}>
                            {role.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

/** Team member table with inline role selection and removal. */
function TeamTable({
    teams,
    roles,
    onChangeRole,
    onRemove,
}: {
    teams: Paginated<Team>;
    roles: RoleOption[];
    onChangeRole: (member: Team, role: string) => void;
    onRemove: (member: Team) => void;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{teams.total} team members</CardTitle>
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
                                Invited
                            </th>
                            <th className="py-2 font-medium">
                                <span className="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {teams.data.map((member) => (
                            <tr
                                key={member.id}
                                className="border-b last:border-0"
                            >
                                <td className="py-3 pr-4">
                                    <div className="font-medium">
                                        {member.name}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {member.email}
                                    </div>
                                </td>
                                <td className="py-3 pr-4">
                                    <Select
                                        value={member.role}
                                        onValueChange={(value) =>
                                            onChangeRole(member, value)
                                        }
                                    >
                                        <SelectTrigger
                                            className="w-36"
                                            aria-label={`Role for ${member.name}`}
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {roles.map((role) => (
                                                <SelectItem
                                                    key={role.value}
                                                    value={role.value}
                                                >
                                                    {role.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </td>
                                <td className="py-3 pr-4">
                                    {member.invited_at ? (
                                        <Badge variant="secondary">
                                            {member.invited_at.slice(
                                                0,
                                                10,
                                            )}
                                        </Badge>
                                    ) : (
                                        '—'
                                    )}
                                </td>
                                <td className="py-3 text-right">
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => onRemove(member)}
                                        aria-label={`Remove ${member.name}`}
                                    >
                                        <Trash2 className="size-4 text-destructive" />
                                    </Button>
                                </td>
                            </tr>
                        ))}
                        {teams.data.length === 0 && (
                            <tr>
                                <td
                                    colSpan={4}
                                    className="py-6 text-center text-muted-foreground"
                                >
                                    No team members yet.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </CardContent>
        </Card>
    );
}

/** Invite dialog capturing name, email, and role. */
function InviteDialog({
    open,
    roles,
    form,
    onOpenChange,
    onSubmit,
}: {
    open: boolean;
    roles: RoleOption[];
    form: ReturnType<typeof useForm<InviteForm>>;
    onOpenChange: (open: boolean) => void;
    onSubmit: (event: React.FormEvent) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Invite a team member</DialogTitle>
                    <DialogDescription>
                        They will receive an email with a link to set their
                        own password.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={onSubmit} className="space-y-4">
                    <div className="grid gap-2">
                        <Label htmlFor="invite-name">Name *</Label>
                        <Input
                            id="invite-name"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            required
                        />
                        {form.errors.name && (
                            <p className="text-sm text-destructive">
                                {form.errors.name}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="invite-email">Email *</Label>
                        <Input
                            id="invite-email"
                            type="email"
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                            required
                        />
                        {form.errors.email && (
                            <p className="text-sm text-destructive">
                                {form.errors.email}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="invite-role">Role *</Label>
                        <Select
                            value={form.data.role}
                            onValueChange={(value) =>
                                form.setData('role', value as TeamRole)
                            }
                        >
                            <SelectTrigger id="invite-role">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {roles.map((role) => (
                                    <SelectItem
                                        key={role.value}
                                        value={role.value}
                                    >
                                        {role.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {form.errors.role && (
                            <p className="text-sm text-destructive">
                                {form.errors.role}
                            </p>
                        )}
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            <Plus className="size-4" />
                            Send invitation
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

AdminUsers.layout = {
    breadcrumbs: [
        { title: 'Admin Overview', href: '/admin' },
        { title: 'Team', href: '/admin/users' },
    ],
};
