<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifies a parent when their child is moved into a different class.
 */
class ChildClassChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $childName,
        private readonly ?string $fromClassName,
        private readonly string $toClassName,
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
     * @return array<string, string|null>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'child' => $this->childName,
            'from' => $this->fromClassName,
            'to' => $this->toClassName,
            'message' => $this->message(),
        ];
    }

    /**
     * Build the email representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('A class change for your child'))
            ->line($this->message());
    }

    /**
     * Compose the notification message, noting the previous class when known.
     */
    private function message(): string
    {
        if ($this->fromClassName === null) {
            return __(':child has been placed in :to.', [
                'child' => $this->childName,
                'to' => $this->toClassName,
            ]);
        }

        return __(':child has moved from :from to :to.', [
            'child' => $this->childName,
            'from' => $this->fromClassName,
            'to' => $this->toClassName,
        ]);
    }
}
