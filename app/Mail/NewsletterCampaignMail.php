<?php

namespace App\Mail;

use App\Models\NewsletterCampaign;
use App\Services\NewsletterBody;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * A newsletter delivered to a single subscriber with open/click tracking and a
 * one-click unsubscribe link.
 */
class NewsletterCampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public NewsletterCampaign $campaign,
        public ?string $unsubscribeUrl = null,
        public ?string $openUrl = null,
        public ?string $clickUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->campaign->subject);
    }

    /**
     * RFC 8058 one-click unsubscribe headers.
     */
    public function headers(): Headers
    {
        if ($this->unsubscribeUrl === null) {
            return new Headers;
        }

        return new Headers(
            text: [
                'List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>',
                'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            ],
        );
    }

    public function content(): Content
    {
        // Link tracking only applies when this send belongs to a recipient.
        $body = app(NewsletterBody::class)->sanitize($this->campaign->body);

        if ($this->clickUrl !== null) {
            $body = app(NewsletterBody::class)->trackLinks($body, $this->clickUrl);
        }

        return new Content(
            view: 'mail.newsletter-campaign',
            with: [
                'subject' => $this->campaign->subject,
                'previewText' => $this->campaign->preview_text,
                'body' => $body,
                'unsubscribeUrl' => $this->unsubscribeUrl,
                'openUrl' => $this->openUrl,
            ],
        );
    }
}
