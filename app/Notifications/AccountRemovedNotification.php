<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifies a team member that their account has been deactivated.
 */
class AccountRemovedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $actorName) {}

    /**
     * Deliver by email; the account is deactivated, so no in-app channel is used.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the email representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your account has been deactivated'))
            ->line(__(':actor has deactivated your :app team account.', [
                'actor' => $this->actorName,
                'app' => config('app.name'),
            ]))
            ->line(__('You no longer have access to the administration console. Contact an administrator if you think this is a mistake.'));
    }
}
