<?php

namespace App\Actions;

use App\Enums\ModerationAction;
use App\Models\User;
use App\Notifications\AccountStatusChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Applies administrator moderation decisions to a member account: suspend,
 * close, or reinstate. Every decision is logged, audited, and notified.
 */
class ModerateAccount
{
    public function __construct(private readonly RecordAuditLog $audit) {}

    /**
     * Suspend an account until the given number of days have passed.
     */
    public function suspend(User $target, User $actor, string $reason, int $days): void
    {
        $this->guard($target, $actor);

        $endsAt = now()->addDays($days);

        $target->forceFill(['suspended_until' => $endsAt])->save();

        $this->record(ModerationAction::Suspend, $target, $actor, $reason, $endsAt);

        $this->notify($target, 'suspend', __(':actor suspended your account until :date.', [
            'actor' => $actor->name,
            'date' => $endsAt->toFormattedDateString(),
        ]));
    }

    /**
     * Close (deactivate) an account, blocking sign-in while retaining data.
     */
    public function close(User $target, User $actor, string $reason): void
    {
        $this->guard($target, $actor);

        $target->forceFill(['deactivated_at' => now(), 'suspended_until' => null])->save();

        $this->record(ModerationAction::Close, $target, $actor, $reason, null);

        $this->notify($target, 'close', __(':actor closed your account.', [
            'actor' => $actor->name,
        ]));
    }

    /**
     * Reinstate an account, clearing any suspension or closure.
     */
    public function reinstate(User $target, User $actor, ?string $reason = null): void
    {
        $this->guard($target, $actor);

        $target->forceFill(['deactivated_at' => null, 'suspended_until' => null])->save();

        $this->record(ModerationAction::Reinstate, $target, $actor, $reason, null);

        $this->notify($target, 'reinstate', __(':actor reinstated your account. You can sign in again.', [
            'actor' => $actor->name,
        ]));
    }

    /**
     * Persist the moderation decision, its audit entry, and the notification.
     */
    private function record(ModerationAction $action, User $target, User $actor, ?string $reason, mixed $endsAt): void
    {
        DB::transaction(function () use ($action, $target, $actor, $reason, $endsAt): void {
            $target->moderationActions()->create([
                'action' => $action,
                'reason' => $reason,
                'ends_at' => $endsAt,
                'actor_id' => $actor->id,
            ]);

            $this->audit->handle("account.{$action->value}", $target, [
                'reason' => $reason,
                'ends_at' => $endsAt?->toDateTimeString(),
            ], $actor);
        });
    }

    /**
     * Send the status-change notification to the moderated member.
     */
    private function notify(User $target, string $action, string $message): void
    {
        $target->notify(new AccountStatusChangedNotification(
            headline: AccountStatusChangedNotification::headlineFor($action),
            message: $message,
        ));
    }

    /**
     * Refuse moderation of one's own account or of another administrator.
     */
    private function guard(User $target, User $actor): void
    {
        if ($actor->is($target)) {
            throw ValidationException::withMessages([
                'member' => __('You cannot moderate your own account.'),
            ]);
        }

        if ($target->isAdmin()) {
            throw ValidationException::withMessages([
                'member' => __('Administrator accounts cannot be moderated.'),
            ]);
        }
    }
}
