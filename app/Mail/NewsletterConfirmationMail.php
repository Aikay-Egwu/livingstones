<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Double opt-in confirmation email sent to new newsletter subscribers.
 */
class NewsletterConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public NewsletterSubscriber $subscriber) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirm your Living Stones subscription',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.newsletter-confirmation',
            text: 'mail.newsletter-confirmation-text',
            with: [
                'confirmUrl' => route('newsletter.confirm', $this->subscriber->confirmation_token),
                'unsubscribeUrl' => route('newsletter.unsubscribe', $this->subscriber->confirmation_token),
            ],
        );
    }
}
