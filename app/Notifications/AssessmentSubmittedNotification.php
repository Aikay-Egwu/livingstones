<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Confirms to a parent that a child's assessment was submitted.
 */
class AssessmentSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $childName,
        private readonly string $assessmentTitle,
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
     * Summary shared by the database and mail channels.
     *
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'child' => $this->childName,
            'assessment' => $this->assessmentTitle,
            'message' => $this->message(),
        ];
    }

    /**
     * Build the email representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Assessment submission received'))
            ->line($this->message());
    }

    /**
     * Compose the confirmation message.
     */
    private function message(): string
    {
        return __(':child\'s submission for “:assessment” has been received.', [
            'child' => $this->childName,
            'assessment' => $this->assessmentTitle,
        ]);
    }
}
