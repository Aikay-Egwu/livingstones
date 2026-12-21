<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Informs staff that a newsletter campaign could not be dispatched.
 */
class NewsletterCampaignFailedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $campaignSubject,
        private readonly string $reason,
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
            'message' => __('Newsletter “:subject” failed: :reason', [
                'subject' => $this->campaignSubject,
                'reason' => $this->reason,
            ]),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Newsletter delivery failed'))
            ->line(__('“:subject” could not be sent.', ['subject' => $this->campaignSubject]))
            ->line(__('Reason: :reason', ['reason' => $this->reason]));
    }
}
