<?php

namespace App\Jobs;

use App\Enums\Role;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSend;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\NewsletterCampaignFailedNotification;
use App\Notifications\NewsletterCampaignSentNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Fans a campaign out to its audience: it creates a delivery record per
 * subscriber and queues an individual send job for each. Chunking keeps memory
 * flat and lets the work survive a large audience without a request timeout.
 */
class SendNewsletterCampaign implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $campaignId) {}

    public function handle(): void
    {
        $campaign = NewsletterCampaign::with('segment')->find($this->campaignId);

        if ($campaign === null || $campaign->status === NewsletterCampaign::STATUS_SENT) {
            return;
        }

        $campaign->update(['status' => NewsletterCampaign::STATUS_SENDING]);

        try {
            $count = 0;

            $this->audience($campaign)
                ->chunkById(500, function ($subscribers) use ($campaign, &$count): void {
                    /** @var Collection<int, NewsletterSubscriber> $subscribers */
                    foreach ($subscribers as $subscriber) {
                        // Idempotent: retries reuse the existing delivery record.
                        $send = NewsletterSend::firstOrCreate(
                            ['campaign_id' => $campaign->id, 'subscriber_id' => $subscriber->id],
                            ['token' => Str::random(40)],
                        );

                        SendNewsletterToSubscriber::dispatch($send->id);
                        $count++;
                    }
                });

            $campaign->update([
                'status' => NewsletterCampaign::STATUS_SENT,
                'recipients_count' => $count,
                'sent_at' => now(),
            ]);

            $this->notifyStaff(new NewsletterCampaignSentNotification($campaign->subject, $count));
        } catch (Throwable $exception) {
            $campaign->update(['status' => NewsletterCampaign::STATUS_FAILED]);

            $this->notifyStaff(new NewsletterCampaignFailedNotification(
                $campaign->subject,
                $exception->getMessage(),
            ));

            throw $exception;
        }
    }

    /**
     * Confirmed subscribers for the campaign, narrowed to its segment if set.
     *
     * @return Builder<NewsletterSubscriber>
     */
    private function audience(NewsletterCampaign $campaign): Builder
    {
        $query = NewsletterSubscriber::query()->confirmed();

        if ($campaign->segment !== null) {
            $query->forSegment($campaign->segment);
        }

        return $query;
    }

    /**
     * Notify every staff and administrator of the campaign outcome.
     */
    private function notifyStaff(object $notification): void
    {
        User::query()
            ->whereIn('role', [Role::Staff->value, Role::Admin->value])
            ->get()
            ->each(fn (User $user) => $user->notify($notification));
    }
}
