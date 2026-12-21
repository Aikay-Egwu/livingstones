<?php

namespace App\Http\Controllers\Admin;

use App\Actions\InviteTeamMember;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeamMemberRequest;
use App\Http\Requests\Admin\UpdateTeamMemberRequest;
use App\Models\User;
use App\Notifications\AccountRemovedNotification;
use App\Notifications\RoleChangedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administrator-only console for provisioning staff and other administrators.
 */
class UserManagementController extends Controller
{
    /**
     * Paginated list of active staff and administrators, optionally filtered by role.
     */
    public function index(Request $request): Response
    {
        $role = $request->string('role')->toString();

        $teams = User::query()
            ->whereIn('role', [Role::Staff->value, Role::Admin->value])
            ->whereNull('deactivated_at')
            ->when(
                in_array($role, [Role::Staff->value, Role::Admin->value], true),
                fn ($query) => $query->where('role', $role),
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'invited_at' => $user->invited_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/users', [
            'teams' => $teams,
            'filters' => ['role' => $role],
            'roles' => collect([Role::Staff, Role::Admin])->map(fn (Role $role) => [
                'value' => $role->value,
                'label' => $role->label(),
            ]),
        ]);
    }

    /**
     * Invite a new staff or administrator account.
     */
    public function store(StoreTeamMemberRequest $request, InviteTeamMember $invite): RedirectResponse
    {
        $invite->handle(
            $request->validated('name'),
            $request->validated('email'),
            Role::from($request->validated('role')),
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent.')]);

        return back();
    }

    /**
     * Promote or demote a team member between staff and administrator.
     */
    public function update(UpdateTeamMemberRequest $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);

        $role = Role::from($request->validated('role'));

        // The final administrator must never be demoted (including self-demotion).
        if ($user->isAdmin() && $role !== Role::Admin && $this->activeAdminCount() <= 1) {
            return back()->withErrors(['role' => __('At least one administrator must remain.')]);
        }

        $user->forceFill(['role' => $role])->save();

        $user->notify(new RoleChangedNotification($role->label(), $request->user()->name));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        return back();
    }

    /**
     * Remove a team member by deactivating their account (audit history is kept).
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->ensureManageable($user);

        $actor = $request->user();

        // An administrator cannot remove their own account.
        if ($actor->is($user)) {
            return back()->withErrors(['member' => __('You cannot remove your own account.')]);
        }

        // The final administrator must never be removed.
        if ($user->isAdmin() && $this->activeAdminCount() <= 1) {
            return back()->withErrors(['member' => __('At least one administrator must remain.')]);
        }

        $user->forceFill(['deactivated_at' => now()])->save();

        $user->notify(new AccountRemovedNotification($actor->name));

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name has been removed.', ['name' => $user->name])]);

        return back();
    }

    /**
     * Ensure the target is a team member, not a parent account.
     */
    private function ensureManageable(User $user): void
    {
        abort_unless($user->role->canManage(), 404);
    }

    /**
     * Count administrators who are still active, used for lockout guards.
     */
    private function activeAdminCount(): int
    {
        return User::query()
            ->where('role', Role::Admin->value)
            ->whereNull('deactivated_at')
            ->count();
    }
}
