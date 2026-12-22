<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Confirms to a parent that a child was removed from their account.
 */
class ChildRemovedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $childName,
        private readonly ?string $actorName = null,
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
            'actor' => $this->actorName,
            'message' => $this->message(),
        ];
    }

    /**
     * Build the confirmation email.
     *
     * @param  User  $notifiable
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('A child has been removed from your account'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->message())
            ->line(__('If you did not expect this change, please contact the ministry.'))
            ->action(__('View your children'), route('portal.children.index'));
    }

    /**
     * Compose the confirmation message, naming the staff actor when known.
     */
    private function message(): string
    {
        if ($this->actorName === null) {
            return __(':child has been removed from your :app account.', [
                'child' => $this->childName,
                'app' => config('app.name'),
            ]);
        }

        return __(':actor removed :child from your :app account.', [
            'actor' => $this->actorName,
            'child' => $this->childName,
            'app' => config('app.name'),
        ]);
    }
}
