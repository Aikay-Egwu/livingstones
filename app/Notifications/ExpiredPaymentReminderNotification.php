<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reminds a parent that one or more monthly student payments have expired.
 */
class ExpiredPaymentReminderNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<int, string>  $months
     */
    public function __construct(
        private readonly string $childName,
        private readonly array $months,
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
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'child' => $this->childName,
            'months' => $this->months,
            'message' => $this->message(),
        ];
    }

    /**
     * Build the email representation of the reminder.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Payment reminder for :child', ['child' => $this->childName]))
            ->line($this->message())
            ->action(__('View payments'), route('portal.payments.index'));
    }

    /**
     * Compose the reminder message covering every newly expired month.
     */
    private function message(): string
    {
        $sentences = [
            __('Our records show that the monthly payment for :child has expired for: :months.', [
                'child' => $this->childName,
                'months' => implode(', ', $this->months),
            ]),
        ];

        if ((float) $this->amount > 0) {
            $sentences[] = __('The monthly amount is :currency :amount.', [
                'currency' => $this->currency,
                'amount' => $this->amount,
            ]);
        }

        $sentences[] = __('Please contact the ministry office to arrange payment.');

        return implode(' ', $sentences);
    }
}
