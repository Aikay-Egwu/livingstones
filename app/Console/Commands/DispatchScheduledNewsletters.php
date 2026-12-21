<?php

namespace App\Console\Commands;

use App\Jobs\SendNewsletterCampaign;
use App\Models\NewsletterCampaign;
use Illuminate\Console\Command;

/**
 * Dispatches any campaign whose scheduled time has arrived. Runs frequently so
 * scheduled newsletters go out close to their intended time.
 */
class DispatchScheduledNewsletters extends Command
{
    /**
     * @var string
     */
    protected $signature = 'newsletter:dispatch-scheduled';

    /**
     * @var string
     */
    protected $description = 'Queue newsletter campaigns whose scheduled time has passed';

    public function handle(): int
    {
        $due = NewsletterCampaign::query()
            ->where('status', NewsletterCampaign::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($due as $campaign) {
            SendNewsletterCampaign::dispatch($campaign->id);
        }

        $this->info("Dispatched {$due->count()} scheduled newsletter(s).");

        return self::SUCCESS;
    }
}
