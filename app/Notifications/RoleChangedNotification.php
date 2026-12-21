<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifies a team member when an administrator changes their role.
 */
class RoleChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $roleLabel,
        private readonly string $actorName,
    ) {}

    /**
     * Deliver in-app and by email.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'role' => $this->roleLabel,
            'actor' => $this->actorName,
            'message' => $this->message(),
        ];
    }

    /**
     * Build the email representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your role has changed'))
            ->line($this->message());
    }

    /**
     * Compose the notification message.
     */
    private function message(): string
    {
        return __(':actor changed your role to :role.', [
            'actor' => $this->actorName,
            'role' => $this->roleLabel,
        ]);
    }
}
