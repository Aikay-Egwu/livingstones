<?php

namespace App\Models;

use Database\Factories\TrackerSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A parent's uploaded photo of a child's completed monthly tracker.
 *
 * @property int $id
 * @property int $child_id
 * @property int|null $submitted_by_id
 * @property string $month
 * @property string $photo_path
 * @property Carbon|null $submitted_at
 */
#[Fillable(['child_id', 'submitted_by_id', 'month', 'photo_path', 'submitted_at'])]
class TrackerSubmission extends Model
{
    /** @use HasFactory<TrackerSubmissionFactory> */
    use HasFactory;

    /**
     * Cast the submission timestamp.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * The child the tracker belongs to.
     *
     * @return BelongsTo<Child, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /**
     * The parent account that uploaded the tracker.
     *
     * @return BelongsTo<User, $this>
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_id');
    }
}
