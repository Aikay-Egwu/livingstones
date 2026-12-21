<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A personal note a student keeps while studying a teaching.
 *
 * @property int $id
 * @property int $child_id
 * @property int $teaching_id
 * @property string $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['child_id', 'teaching_id', 'body'])]
class TeachingNote extends Model
{
    /**
     * The student who wrote the note.
     *
     * @return BelongsTo<Child, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /**
     * The teaching the note is about.
     *
     * @return BelongsTo<Teaching, $this>
     */
    public function teaching(): BelongsTo
    {
        return $this->belongsTo(Teaching::class);
    }
}
