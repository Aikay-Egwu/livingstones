<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\ModerationAction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Directory of members and their families for staff oversight.
 */
class MemberController extends Controller
{
    /**
     * Searchable list of members with family and growth summaries.
     */
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->value());
        $role = Role::tryFrom($request->string('role')->value());

        $members = User::query()
            ->withCount(['children', 'growthRecords'])
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")))
            ->when($role, fn ($query) => $query->where('role', $role->value))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'location' => $user->location,
                'whatsapp' => $user->whatsapp,
                'children_count' => $user->children_count,
                'growth_records_count' => $user->growth_records_count,
                'joined_at' => $user->created_at->toDateString(),
            ]);

        return Inertia::render('admin/members', [
            'members' => $members,
            'filters' => [
                'search' => $search,
                'role' => $role?->value,
            ],
        ]);
    }

    /**
     * Member detail with their children, moderation controls, and audit history.
     */
    public function show(Request $request, User $member): Response
    {
        $children = $member->children()->with('classRoom:id,name')->orderBy('first_name')->get();

        // Audit entries for the member and each of their children.
        $activities = AuditLog::query()
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query
                    ->where('subject_type', $member->getMorphClass())
                    ->where('subject_id', $member->id))
                ->orWhere(fn ($query) => $query
                    ->where('subject_type', (new Child)->getMorphClass())
                    ->whereIn('subject_id', $children->pluck('id'))))
            ->with('actor')
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'action' => $log->action,
                'subject' => $log->subject_type === $member->getMorphClass() ? __('Member profile') : __('Child profile'),
                'actor' => $log->actor instanceof User ? $log->actor->name : __('System'),
                'at' => $log->created_at->toDateTimeString(),
            ]);

        // Moderation history, newest first.
        $moderationHistory = $member->moderationActions()
            ->with('actor:id,name')
            ->latest('id')
            ->get()
            ->map(fn (ModerationAction $action): array => [
                'id' => $action->id,
                'action' => $action->action->value,
                'action_label' => $action->action->label(),
                'reason' => $action->reason,
                'ends_at' => $action->ends_at?->toDateString(),
                'actor' => $action->actor->name ?? __('System'),
                'at' => $action->created_at->toDateTimeString(),
            ]);

        return Inertia::render('admin/member-detail', [
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'role' => $member->role->value,
                'location' => $member->location,
                'whatsapp' => $member->whatsapp,
                'is_suspended' => $member->isSuspended(),
                'suspended_until' => $member->suspended_until?->toDateString(),
                'is_deactivated' => $member->isDeactivated(),
                'can_moderate' => $this->canModerate($request->user(), $member),
            ],
            'children' => $children->map(fn (Child $child): array => [
                'id' => $child->id,
                'first_name' => $child->first_name,
                'last_name' => $child->last_name,
                'age_group' => $child->age_group,
                'date_of_birth' => $child->date_of_birth?->toDateString(),
                'class_id' => $child->class_id,
                'class_name' => $child->classRoom?->name,
                'whatsapp' => $child->whatsapp,
                'notes' => $child->notes,
            ]),
            'classes' => $this->classOptions(),
            'activities' => $activities,
            'moderationHistory' => $moderationHistory,
        ]);
    }

    /**
     * Only administrators may moderate, and never themselves or another admin.
     */
    private function canModerate(User $viewer, User $member): bool
    {
        return $viewer->isAdmin() && ! $viewer->is($member) && ! $member->isAdmin();
    }

    /**
     * Active classes shaped for the class picker.
     *
     * @return Collection<int, array{id: int, name: string, min_age: int, max_age: int}>
     */
    private function classOptions(): Collection
    {
        return ClassRoom::query()
            ->active()
            ->orderBy('min_age')
            ->get(['id', 'name', 'min_age', 'max_age'])
            ->map(fn (ClassRoom $class) => [
                'id' => $class->id,
                'name' => $class->name,
                'min_age' => $class->min_age,
                'max_age' => $class->max_age,
            ]);
    }
}
