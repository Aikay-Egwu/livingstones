<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Welcomes a parent when their member account is created.
 */
class MemberWelcomeNotification extends Notification
{
    use Queueable;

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
     * Human-readable summary stored for the in-app notification.
     *
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message()];
    }

    /**
     * Build the welcome email.
     *
     * @param  User  $notifiable
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Welcome to :app', ['app' => config('app.name')]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->message())
            ->line(__('From your parent portal you can add your children, follow teachings, keep up with daily habits, and manage your membership.'))
            ->action(__('Open your parent portal'), route('portal.dashboard'))
            ->line(__('If you have not verified your email address yet, use the verification link we sent you.'));
    }

    /**
     * Compose the welcome message.
     */
    private function message(): string
    {
        return __('Welcome to :app — your member account is ready.', ['app' => config('app.name')]);
    }
}
