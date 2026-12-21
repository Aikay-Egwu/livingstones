<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ReassignChildClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReassignChildClassRequest;
use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\ClassTransitionProposal;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Review queue for proposed class moves and manual reassignment by staff.
 */
class ClassTransitionController extends Controller
{
    use AuthorizesRequests;

    /**
     * Pending proposals awaiting review, plus recently decided proposals.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ClassTransitionProposal::class);

        return Inertia::render('admin/transitions', [
            'proposals' => ClassTransitionProposal::query()
                ->pending()
                ->with($this->relations())
                ->latest('id')
                ->get()
                ->map(fn (ClassTransitionProposal $proposal) => $this->present($proposal)),
            'history' => ClassTransitionProposal::query()
                ->where('status', '!=', ClassTransitionProposal::STATUS_PENDING)
                ->with($this->relations())
                ->latest('reviewed_at')
                ->limit(20)
                ->get()
                ->map(fn (ClassTransitionProposal $proposal) => $this->present($proposal)),
        ]);
    }

    /**
     * Approve a proposal: move the child, then record the decision.
     */
    public function approve(Request $request, ClassTransitionProposal $proposal, ReassignChildClass $reassign): RedirectResponse
    {
        $this->authorize('review', $proposal);
        abort_unless($proposal->isPending(), 409);

        $child = $proposal->child;
        $target = $proposal->toClass;

        if ($child !== null && $target !== null) {
            $reassign->handle($child, $target, 'proposal', $request->user());
        }

        $this->record($request, $proposal, ClassTransitionProposal::STATUS_APPROVED);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class change approved.')]);

        return back();
    }

    /**
     * Reject a proposal without moving the child.
     */
    public function reject(Request $request, ClassTransitionProposal $proposal): RedirectResponse
    {
        $this->authorize('review', $proposal);
        abort_unless($proposal->isPending(), 409);

        $this->record($request, $proposal, ClassTransitionProposal::STATUS_REJECTED);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class change rejected.')]);

        return back();
    }

    /**
     * Manually move a member's child into another class.
     */
    public function reassign(ReassignChildClassRequest $request, User $member, Child $child, ReassignChildClass $reassign): RedirectResponse
    {
        abort_unless($child->user_id === $member->id, 404);

        $this->authorize('update', $child);

        $target = ClassRoom::query()->whereKey($request->validated('class_id'))->firstOrFail();

        $reassign->handle($child, $target, 'manual', $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Child moved to a new class.')]);

        return back();
    }

    /**
     * Mark a proposal as approved or rejected by the current reviewer.
     */
    private function record(Request $request, ClassTransitionProposal $proposal, string $status): void
    {
        $proposal->update([
            'status' => $status,
            'reviewed_by_id' => $request->user()?->id,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Relations shared by the pending list and the history list.
     *
     * @return array<int, string>
     */
    private function relations(): array
    {
        return [
            'child:id,first_name,last_name,user_id',
            'child.user:id,name',
            'fromClass:id,name',
            'toClass:id,name',
        ];
    }

    /**
     * Shape a proposal for the review queue.
     *
     * @return array<string, mixed>
     */
    private function present(ClassTransitionProposal $proposal): array
    {
        return [
            'id' => $proposal->id,
            'child_name' => $proposal->child?->fullName(),
            'parent_name' => $proposal->child?->user?->name,
            'from_class_name' => $proposal->fromClass?->name,
            'to_class_id' => $proposal->to_class_id,
            'to_class_name' => $proposal->toClass?->name,
            'status' => $proposal->status,
            'reason' => $proposal->reason,
            'created_at' => $proposal->created_at?->toDateString(),
            'reviewed_at' => $proposal->reviewed_at?->toDateTimeString(),
        ];
    }
}
