<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterCampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Oversee subscribers and distribute monthly newsletter campaigns.
 */
class NewsletterController extends Controller
{
    /**
     * Show subscribers alongside the campaign history.
     */
    public function index(): Response
    {
        return Inertia::render('admin/newsletter', [
            'subscribers' => NewsletterSubscriber::query()
                ->latest()
                ->paginate(15, ['*'], 'subscribers_page')
                ->through(fn (NewsletterSubscriber $subscriber) => [
                    'id' => $subscriber->id,
                    'email' => $subscriber->email,
                    'status' => $subscriber->status,
                    'confirmed_at' => $subscriber->confirmed_at?->toDateString(),
                ]),
            'campaigns' => NewsletterCampaign::query()
                ->latest()
                ->get()
                ->map(fn (NewsletterCampaign $campaign) => [
                    'id' => $campaign->id,
                    'subject' => $campaign->subject,
                    'status' => $campaign->status,
                    'recipients_count' => $campaign->recipients_count,
                    'sent_at' => $campaign->sent_at?->toDateTimeString(),
                ]),
            'stats' => [
                'confirmed' => NewsletterSubscriber::query()->confirmed()->count(),
                'pending' => NewsletterSubscriber::query()->where('status', NewsletterSubscriber::STATUS_PENDING)->count(),
            ],
        ]);
    }

    /**
     * Save a new newsletter campaign as a draft.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        NewsletterCampaign::create([...$validated, 'status' => NewsletterCampaign::STATUS_DRAFT]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign saved as a draft.')]);

        return back();
    }

    /**
     * Queue a campaign to every confirmed subscriber.
     */
    public function send(NewsletterCampaign $campaign): RedirectResponse
    {
        if ($campaign->status === NewsletterCampaign::STATUS_SENT) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('This campaign has already been sent.')]);

            return back();
        }

        $subscribers = NewsletterSubscriber::query()->confirmed()->get();

        foreach ($subscribers as $subscriber) {
            Mail::to($subscriber->email)->queue(new NewsletterCampaignMail(
                $campaign,
                route('newsletter.unsubscribe', $subscriber->confirmation_token),
            ));
        }

        $campaign->update([
            'status' => NewsletterCampaign::STATUS_SENT,
            'recipients_count' => $subscribers->count(),
            'sent_at' => now(),
        ]);

        Log::info('Newsletter campaign dispatched', [
            'campaign_id' => $campaign->id,
            'recipients' => $subscribers->count(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign queued for delivery.')]);

        return back();
    }
}
