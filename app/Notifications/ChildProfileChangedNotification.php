<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifies a parent when a staff member adds, updates, or removes one of their children.
 */
class ChildProfileChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $childName,
        private readonly string $action,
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
     * Human-readable summary shared by the database and mail channels.
     *
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'child' => $this->childName,
            'action' => $this->action,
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
            ->subject(__('A child profile was changed'))
            ->line($this->message());
    }

    /**
     * Compose the notification message.
     */
    private function message(): string
    {
        return __(':actor :action the profile for :child.', [
            'actor' => $this->actorName,
            'action' => $this->action,
            'child' => $this->childName,
        ]);
    }
}
