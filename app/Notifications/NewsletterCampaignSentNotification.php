<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Informs staff that a newsletter campaign finished dispatching.
 */
class NewsletterCampaignSentNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $campaignSubject,
        private readonly int $recipients,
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
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => __('Newsletter “:subject” queued for :count subscribers.', [
                'subject' => $this->campaignSubject,
                'count' => $this->recipients,
            ]),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Newsletter queued'))
            ->line(__('“:subject” was queued for delivery to :count subscribers.', [
                'subject' => $this->campaignSubject,
                'count' => $this->recipients,
            ]));
    }
}
