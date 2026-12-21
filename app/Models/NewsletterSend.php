<?php

namespace App\Models;

use App\Enums\NewsletterSendStatus;
use Database\Factories\NewsletterSendFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A single newsletter delivery to one subscriber, including open/click tracking.
 *
 * @property int $id
 * @property int $campaign_id
 * @property int $subscriber_id
 * @property string $token
 * @property NewsletterSendStatus $status
 * @property Carbon|null $sent_at
 * @property Carbon|null $opened_at
 * @property Carbon|null $clicked_at
 * @property string|null $error
 */
#[Fillable([
    'campaign_id', 'subscriber_id', 'token', 'status',
    'sent_at', 'opened_at', 'clicked_at', 'error',
])]
class NewsletterSend extends Model
{
    /** @use HasFactory<NewsletterSendFactory> */
    use HasFactory;

    /**
     * Cast the status enum and tracking timestamps.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => NewsletterSendStatus::class,
            'sent_at' => 'datetime',
            'opened_at' => 'datetime',
            'clicked_at' => 'datetime',
        ];
    }

    /**
     * The campaign this delivery belongs to.
     *
     * @return BelongsTo<NewsletterCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(NewsletterCampaign::class, 'campaign_id');
    }

    /**
     * The subscriber this delivery was sent to.
     *
     * @return BelongsTo<NewsletterSubscriber, $this>
     */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(NewsletterSubscriber::class, 'subscriber_id');
    }
}
