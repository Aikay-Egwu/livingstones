<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\NewsletterSubscriberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A newsletter subscriber with double opt-in state, tags, and delivery history.
 *
 * @property int $id
 * @property string $email
 * @property string|null $name
 * @property array<int, string>|null $tags
 * @property string|null $source
 * @property string $status
 * @property string|null $confirmation_token
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $unsubscribed_at
 * @property Carbon|null $last_sent_at
 */
#[Fillable([
    'email', 'name', 'tags', 'source', 'status', 'confirmation_token',
    'confirmed_at', 'unsubscribed_at', 'last_sent_at',
])]
class NewsletterSubscriber extends Model
{
    /** @use HasFactory<NewsletterSubscriberFactory> */
    use Auditable, HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_UNSUBSCRIBED = 'unsubscribed';

    /** Statuses a subscriber may hold. */
    public const STATUSES = [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_UNSUBSCRIBED];

    /**
     * Guarantee every subscriber has a stable token so confirmation and
     * unsubscribe links work no matter which path created the record.
     */
    protected static function booted(): void
    {
        static::saving(function (NewsletterSubscriber $subscriber): void {
            if (empty($subscriber->confirmation_token)) {
                $subscriber->confirmation_token = Str::random(40);
            }
        });
    }

    /**
     * Cast timestamps and the tags array.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'last_sent_at' => 'datetime',
        ];
    }

    /**
     * Delivery records for this subscriber.
     *
     * @return HasMany<NewsletterSend, $this>
     */
    public function sends(): HasMany
    {
        return $this->hasMany(NewsletterSend::class, 'subscriber_id');
    }

    /**
     * Subscribers who have completed the confirmation step.
     *
     * @param  Builder<NewsletterSubscriber>  $query
     * @return Builder<NewsletterSubscriber>
     */
    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    /**
     * Narrow the query to a stored segment's criteria (tag, status, or role).
     *
     * @param  Builder<NewsletterSubscriber>  $query
     * @return Builder<NewsletterSubscriber>
     */
    public function scopeForSegment(Builder $query, NewsletterSegment $segment): Builder
    {
        return $query
            ->when($segment->tag, fn (Builder $q, string $tag) => $q->whereJsonContains('tags', $tag))
            ->when($segment->status, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($segment->role, fn (Builder $q, string $role) => $q->whereHas(
                'member',
                fn (Builder $member) => $member->where('role', $role),
            ));
    }

    /**
     * The member account sharing this email, when the subscriber is also a member.
     *
     * @return HasOne<User, $this>
     */
    public function member(): HasOne
    {
        return $this->hasOne(User::class, 'email', 'email');
    }
}
