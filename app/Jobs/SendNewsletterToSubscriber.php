<?php

namespace App\Jobs;

use App\Enums\NewsletterSendStatus;
use App\Mail\NewsletterCampaignMail;
use App\Models\NewsletterSend;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Delivers a campaign to a single subscriber, records the delivery outcome, and
 * supplies the tracking URLs used for open and click attribution.
 */
class SendNewsletterToSubscriber implements ShouldQueue
{
    use Queueable;

    /** Retry a few times before giving up on a transient mail failure. */
    public int $tries = 3;

    public function __construct(public int $sendId) {}

    /**
     * Throttle delivery so a large campaign does not overwhelm the mail server.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new RateLimited('newsletters')];
    }

    public function handle(): void
    {
        $send = NewsletterSend::with(['campaign', 'subscriber'])->find($this->sendId);

        if ($send === null || $send->status === NewsletterSendStatus::Sent) {
            return;
        }

        $subscriber = $send->subscriber;

        // A subscriber who opted out mid-campaign is skipped.
        if ($subscriber === null || $subscriber->status !== 'confirmed') {
            return;
        }

        Mail::to($subscriber->email)->send(new NewsletterCampaignMail(
            $send->campaign,
            route('newsletter.unsubscribe', $subscriber->confirmation_token),
            route('newsletter.track.open', $send->token),
            route('newsletter.track.click', $send->token),
        ));

        $send->update(['status' => NewsletterSendStatus::Sent, 'sent_at' => now(), 'error' => null]);
        $subscriber->update(['last_sent_at' => now()]);
    }

    /**
     * Record the failure so the admin dashboard can surface it.
     */
    public function failed(Throwable $exception): void
    {
        NewsletterSend::whereKey($this->sendId)->update([
            'status' => NewsletterSendStatus::Failed->value,
            'error' => $exception->getMessage(),
        ]);
    }
}
