<?php

namespace App\Models;

use Database\Factories\TeachingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A weekly teaching entry in the teachings archive.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $category
 * @property string|null $scripture
 * @property string|null $summary
 * @property string|null $body
 * @property string|null $video_url
 * @property Carbon|null $published_at
 * @property bool $is_featured
 */
#[Fillable(['title', 'slug', 'category', 'scripture', 'summary', 'body', 'video_url', 'published_at', 'is_featured'])]
class Teaching extends Model
{
    /** @use HasFactory<TeachingFactory> */
    use HasFactory;

    /**
     * Cast flags and timestamps.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * Only teachings that have been published.
     *
     * @param  Builder<Teaching>  $query
     * @return Builder<Teaching>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
