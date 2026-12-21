<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Invitation email sent when an administrator provisions a staff or admin account.
 * The link lets the invitee set their own password via the standard reset flow.
 */
class StaffAccountCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $token,
        private readonly string $inviterName,
    ) {}

    /**
     * Invitations are email-only; the account cannot sign in until a password is set.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the invitation email with a password-set link.
     *
     * @param  User  $notifiable
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('You have been invited to the :app team', ['app' => config('app.name')]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__(':inviter has invited you to join the :app team.', [
                'inviter' => $this->inviterName,
                'app' => config('app.name'),
            ]))
            ->action(__('Set your password'), $this->linkTo($notifiable))
            ->line(__('This link expires in 60 minutes. If you were not expecting this invitation, you can ignore this email.'));
    }

    /**
     * Build the signed password-reset link used to activate the account.
     *
     * @param  User  $notifiable
     */
    private function linkTo(object $notifiable): string
    {
        return route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);
    }
}
