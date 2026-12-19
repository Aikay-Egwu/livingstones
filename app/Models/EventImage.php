<?php

namespace App\Models;

use Database\Factories\EventImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single image attached to a past event.
 */
#[Fillable(['event_id', 'path', 'caption', 'sort_order'])]
class EventImage extends Model
{
    /** @use HasFactory<EventImageFactory> */
    use HasFactory;

    /**
     * The event this image belongs to.
     *
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Publicly accessible URL for the stored image.
     */
    public function url(): string
    {
        return str_starts_with($this->path, 'http') ? $this->path : asset('storage/'.$this->path);
    }
}
