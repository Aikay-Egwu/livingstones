<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RecordClassAssignment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreChildRequest;
use App\Http\Requests\Portal\UpdateChildRequest;
use App\Models\Child;
use App\Models\User;
use App\Notifications\ChildAddedNotification;
use App\Notifications\ChildProfileChangedNotification;
use App\Notifications\ChildRemovedNotification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Lets staff and administrators manage the children on any parent account.
 */
class ChildController extends Controller
{
    use AuthorizesRequests;

    /**
     * Add a child to the selected parent account.
     */
    public function store(StoreChildRequest $request, User $member, RecordClassAssignment $assignment): RedirectResponse
    {
        $this->authorize('create', [Child::class, $member]);

        $child = $member->children()->create($request->validated());

        $assignment->handle($child, assignWhenMissing: true);

        $member->notify(new ChildAddedNotification(
            childName: $child->fullName(),
            actorName: $this->actorName($request, $member),
            className: $child->classRoom?->name,
            monthlyFee: $child->classRoom?->fees,
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Child added.')]);

        return back();
    }

    /**
     * Update a child that belongs to the selected parent account.
     */
    public function update(UpdateChildRequest $request, User $member, Child $child, RecordClassAssignment $assignment): RedirectResponse
    {
        abort_unless($child->user_id === $member->id, 404);

        $this->authorize('update', $child);

        $child->update($request->validated());

        $assignment->handle($child);

        $this->notifyParent($request, $member, $child->fullName());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Child updated.')]);

        return back();
    }

    /**
     * Remove a child from the selected parent account.
     */
    public function destroy(Request $request, User $member, Child $child): RedirectResponse
    {
        abort_unless($child->user_id === $member->id, 404);

        $this->authorize('delete', $child);

        $name = $child->fullName();
        $child->delete();

        $member->notify(new ChildRemovedNotification(
            childName: $name,
            actorName: $this->actorName($request, $member),
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Child removed.')]);

        return back();
    }

    /**
     * Notify the parent when a staff member changes their child's profile.
     * No notification is sent when the parent edits their own child.
     */
    private function notifyParent(Request $request, User $member, string $childName): void
    {
        if ($request->user()?->is($member)) {
            return;
        }

        $member->notify(new ChildProfileChangedNotification(
            childName: $childName,
            action: 'updated',
            actorName: $request->user()->name,
        ));
    }

    /**
     * Name the staff member responsible for a change, or null for a self-service action.
     */
    private function actorName(Request $request, User $member): ?string
    {
        $actor = $request->user();

        return $actor?->is($member) ? null : $actor?->name;
    }
}
