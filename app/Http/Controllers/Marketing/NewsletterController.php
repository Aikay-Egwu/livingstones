<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\StoreNewsletterSubscriberRequest;
use App\Mail\NewsletterConfirmationMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Newsletter subscription with a double opt-in confirmation workflow, plus the
 * public archive of past campaigns.
 */
class NewsletterController extends Controller
{
    /**
     * Subscribe an email and queue the confirmation message.
     */
    public function store(StoreNewsletterSubscriberRequest $request): RedirectResponse
    {
        $email = strtolower($request->validated()['email']);

        $subscriber = NewsletterSubscriber::firstOrCreate(
            ['email' => $email],
            [
                'status' => NewsletterSubscriber::STATUS_PENDING,
                'source' => 'website',
                'confirmation_token' => Str::random(40),
            ],
        );

        // Already confirmed subscribers do not need another confirmation email.
        if ($subscriber->status !== NewsletterSubscriber::STATUS_CONFIRMED) {
            // Re-issue a token if the existing one is missing.
            if (empty($subscriber->confirmation_token)) {
                $subscriber->update(['confirmation_token' => Str::random(40)]);
            }

            Mail::to($subscriber->email)->queue(new NewsletterConfirmationMail($subscriber));
        }

        Log::info('Newsletter subscription requested', ['subscriber_id' => $subscriber->id]);

        return back()->with('success', 'Thank you — please check your inbox to confirm your subscription.');
    }

    /**
     * Confirm a subscription using the emailed token.
     */
    public function confirm(string $token): Response
    {
        $subscriber = NewsletterSubscriber::where('confirmation_token', $token)->first();

        if ($subscriber && $subscriber->status !== NewsletterSubscriber::STATUS_CONFIRMED) {
            $subscriber->update([
                'status' => NewsletterSubscriber::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                'unsubscribed_at' => null,
            ]);
        }

        return Inertia::render('marketing/newsletter-status', [
            'status' => $subscriber ? 'confirmed' : 'invalid',
        ]);
    }

    /**
     * Unsubscribe using the emailed token.
     */
    public function unsubscribe(string $token): Response
    {
        $subscriber = $this->markUnsubscribed($token);

        return Inertia::render('marketing/newsletter-status', [
            'status' => $subscriber ? 'unsubscribed' : 'invalid',
        ]);
    }

    /**
     * RFC 8058 one-click unsubscribe, posted by mail clients with no UI.
     */
    public function unsubscribeOneClick(string $token): HttpResponse
    {
        $this->markUnsubscribed($token);

        return response()->noContent();
    }

    /**
     * Flag the subscriber as unsubscribed and return it when the token matched.
     */
    private function markUnsubscribed(string $token): ?NewsletterSubscriber
    {
        $subscriber = NewsletterSubscriber::where('confirmation_token', $token)->first();

        if ($subscriber) {
            $subscriber->update([
                'status' => NewsletterSubscriber::STATUS_UNSUBSCRIBED,
                'unsubscribed_at' => now(),
            ]);
        }

        return $subscriber;
    }

    /**
     * Public archive of campaigns that have already been sent.
     */
    public function archive(): Response
    {
        return Inertia::render('marketing/newsletter', [
            'campaigns' => NewsletterCampaign::query()
                ->sent()
                ->latest('sent_at')
                ->paginate(12)
                ->through(fn (NewsletterCampaign $campaign) => [
                    'slug' => $campaign->slug,
                    'subject' => $campaign->subject,
                    'preview_text' => $campaign->preview_text,
                    'sent_at' => $campaign->sent_at?->toFormattedDateString(),
                ]),
        ]);
    }

    /**
     * Read a single archived campaign.
     */
    public function show(NewsletterCampaign $campaign): Response
    {
        abort_unless($campaign->status === NewsletterCampaign::STATUS_SENT, 404);

        return Inertia::render('marketing/newsletter-show', [
            'campaign' => [
                'subject' => $campaign->subject,
                'body' => $campaign->body,
                'sent_at' => $campaign->sent_at?->toFormattedDateString(),
            ],
        ]);
    }
}
