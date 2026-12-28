<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Confirms to a parent that a child was added to their account.
 */
class ChildAddedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $childName,
        private readonly ?string $actorName = null,
        private readonly ?string $className = null,
        private readonly ?string $monthlyFee = null,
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
            ...($this->className !== null ? ['class' => $this->className, 'monthly_fee' => $this->monthlyFee] : []),
        ];
    }

    /**
     * Build the confirmation email.
     *
     * @param  User  $notifiable
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(__('A child has been added to your account'))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($this->message());

        if ($this->className !== null) {
            $mail->line(__('Class: :class', ['class' => $this->className]));
        } else {
            $mail->line(__('Class: Not assigned yet. Please contact us to confirm your child’s class and monthly fee.'));
        }

        if ($this->monthlyFee !== null) {
            $mail->line(__('Monthly fee: £:fee', ['fee' => $this->monthlyFee]));
        }

        return $mail->line(__('You can review or update their profile in your parent portal.'))
            ->action(__('View your children'), route('portal.children.index'))
            ->markdown('notifications::email', [
                'bankTransfer' => [
                    'accountName' => __('Livingstones Ministry Limited'),
                    'sortCode' => '08-92-50',
                    'accountNumber' => '63294905',
                    'bank' => __('Co-operative bank'),
                    'monthlyFee' => $this->monthlyFee,
                ],
            ]);
    }

    /**
     * Compose the confirmation message, naming the staff actor when known.
     */
    private function message(): string
    {
        if ($this->actorName === null) {
            return __(':child has been added to your :app account.', [
                'child' => $this->childName,
                'app' => config('app.name'),
            ]);
        }

        return __(':actor added :child to your :app account.', [
            'actor' => $this->actorName,
            'child' => $this->childName,
            'app' => config('app.name'),
        ]);
    }
}
