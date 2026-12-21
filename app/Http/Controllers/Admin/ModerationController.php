<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ModerateAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CloseAccountRequest;
use App\Http\Requests\Admin\SuspendAccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Administrator-only moderation of member accounts: suspend, close, reinstate.
 */
class ModerationController extends Controller
{
    /**
     * Suspend a member for a set number of days with a reason.
     */
    public function suspend(SuspendAccountRequest $request, User $member, ModerateAccount $moderate): RedirectResponse
    {
        $moderate->suspend(
            $member,
            $request->user(),
            $request->validated('reason'),
            (int) $request->validated('duration_days'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name has been suspended.', ['name' => $member->name])]);

        return back();
    }

    /**
     * Close (deactivate) a member account with a reason.
     */
    public function close(CloseAccountRequest $request, User $member, ModerateAccount $moderate): RedirectResponse
    {
        $moderate->close($member, $request->user(), $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name has been closed.', ['name' => $member->name])]);

        return back();
    }

    /**
     * Reinstate a suspended or closed member account.
     */
    public function reinstate(Request $request, User $member, ModerateAccount $moderate): RedirectResponse
    {
        $moderate->reinstate($member, $request->user(), $request->string('reason')->toString() ?: null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name has been reinstated.', ['name' => $member->name])]);

        return back();
    }
}
