<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\NewsletterSegmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A saved subscriber segment used to target newsletter campaigns. Criteria are
 * combined with AND: tag, status, and the role of a linked member account.
 *
 * @property int $id
 * @property string $name
 * @property string|null $slug
 * @property string|null $tag
 * @property string|null $status
 * @property string|null $role
 */
#[Fillable(['name', 'slug', 'tag', 'status', 'role'])]
class NewsletterSegment extends Model
{
    /** @use HasFactory<NewsletterSegmentFactory> */
    use Auditable, HasFactory;

    /**
     * Keep a URL-friendly slug in sync with the segment name.
     */
    protected static function booted(): void
    {
        static::saving(function (NewsletterSegment $segment): void {
            if ($segment->slug === null || $segment->slug === '') {
                $segment->slug = self::uniqueSlug($segment->name, $segment->id);
            }
        });
    }

    /**
     * Generate a slug that is unique across segments.
     */
    protected static function uniqueSlug(string $name, ?int $ignoreId): string
    {
        $base = Str::slug($name) ?: 'segment';
        $slug = $base;
        $suffix = 1;

        while (self::query()->where('slug', $slug)->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-".++$suffix;
        }

        return $slug;
    }

    /**
     * Campaigns targeting this segment.
     *
     * @return HasMany<NewsletterCampaign, $this>
     */
    public function campaigns(): HasMany
    {
        return $this->hasMany(NewsletterCampaign::class, 'segment_id');
    }

    /**
     * Human readable description of the segment criteria.
     */
    public function description(): string
    {
        $parts = array_filter([
            $this->tag !== null ? (string) __('tag: :tag', ['tag' => $this->tag]) : null,
            $this->status !== null ? (string) __('status: :status', ['status' => $this->status]) : null,
            $this->role !== null ? (string) __('role: :role', ['role' => $this->role]) : null,
        ]);

        return $parts === [] ? __('All subscribers') : implode(' · ', $parts);
    }
}
