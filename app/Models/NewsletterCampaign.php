<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\NewsletterCampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A newsletter campaign composed and sent by staff. Rich-text body is stored
 * sanitized so it can be rendered safely in email and on the public archive.
 *
 * @property int $id
 * @property string $subject
 * @property string|null $slug
 * @property string|null $preview_text
 * @property string $body
 * @property string $status
 * @property int|null $segment_id
 * @property int|null $recipients_count
 * @property Carbon|null $sent_at
 * @property Carbon|null $scheduled_at
 */
#[Fillable([
    'subject', 'slug', 'preview_text', 'body', 'status', 'segment_id',
    'recipients_count', 'sent_at', 'scheduled_at',
])]
class NewsletterCampaign extends Model
{
    /** @use HasFactory<NewsletterCampaignFactory> */
    use Auditable, HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_SENDING = 'sending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    /**
     * Cast timestamps.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'scheduled_at' => 'datetime',
        ];
    }

    /**
     * Keep a URL-friendly slug in sync with the subject.
     */
    protected static function booted(): void
    {
        static::saving(function (NewsletterCampaign $campaign): void {
            if ($campaign->slug === null || $campaign->slug === '') {
                $campaign->slug = self::uniqueSlug($campaign->subject, $campaign->id);
            }
        });
    }

    /**
     * Per-recipient delivery records for this campaign.
     *
     * @return HasMany<NewsletterSend, $this>
     */
    public function sends(): HasMany
    {
        return $this->hasMany(NewsletterSend::class, 'campaign_id');
    }

    /**
     * The segment this campaign targets, if any.
     *
     * @return BelongsTo<NewsletterSegment, $this>
     */
    public function segment(): BelongsTo
    {
        return $this->belongsTo(NewsletterSegment::class, 'segment_id');
    }

    /**
     * Campaigns that have been delivered, newest first (for the public archive).
     *
     * @param  Builder<NewsletterCampaign>  $query
     * @return Builder<NewsletterCampaign>
     */
    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SENT);
    }

    /**
     * Generate a slug that is unique across campaigns.
     */
    protected static function uniqueSlug(string $subject, ?int $ignoreId): string
    {
        $base = Str::slug($subject) ?: 'newsletter';
        $slug = $base;
        $suffix = 1;

        while (self::query()->where('slug', $slug)->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-".++$suffix;
        }

        return $slug;
    }
}
