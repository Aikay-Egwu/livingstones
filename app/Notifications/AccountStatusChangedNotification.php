<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Informs a member when their account is suspended, closed, or reinstated.
 */
class AccountStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $headline,
        private readonly string $message,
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
        return ['message' => $this->message];
    }

    /**
     * Build the email representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->headline)
            ->line($this->message)
            ->line(__('Contact an administrator if you have any questions.'));
    }

    /**
     * The email subject used by each moderation action.
     */
    public static function headlineFor(string $action): string
    {
        return match ($action) {
            'suspend' => __('Your account has been suspended'),
            'close' => __('Your account has been closed'),
            default => __('Your account has been reinstated'),
        };
    }
}
