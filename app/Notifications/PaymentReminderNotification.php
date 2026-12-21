<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reminds a parent that a child payment failed and needs attention.
 */
class PaymentReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $childName,
        private readonly string $amount,
        private readonly string $currency,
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
            'message' => $this->message(),
        ];
    }

    /**
     * Build the email representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Payment reminder'))
            ->line($this->message());
    }

    /**
     * Compose the reminder message.
     */
    private function message(): string
    {
        return __('A payment of :currency :amount for :child could not be completed. Please update your payment details.', [
            'currency' => $this->currency,
            'amount' => $this->amount,
            'child' => $this->childName,
        ]);
    }
}
