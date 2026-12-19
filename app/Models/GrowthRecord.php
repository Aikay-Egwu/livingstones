<?php

namespace App\Models;

use Database\Factories\GrowthRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A growth assessment recorded by staff for a member in a given area.
 *
 * @property int $id
 * @property int $user_id
 * @property int $growth_area_id
 * @property int $recorded_by_id
 * @property int $score
 * @property string|null $notes
 * @property Carbon $recorded_on
 */
#[Fillable(['user_id', 'growth_area_id', 'recorded_by_id', 'score', 'notes', 'recorded_on'])]
class GrowthRecord extends Model
{
    /** @use HasFactory<GrowthRecordFactory> */
    use HasFactory;

    /**
     * Cast the assessment date.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recorded_on' => 'date',
        ];
    }

    /**
     * The member this record describes.
     *
     * @return BelongsTo<User, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The growth area measured.
     *
     * @return BelongsTo<GrowthArea, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(GrowthArea::class, 'growth_area_id');
    }

    /**
     * The staff member who recorded the assessment.
     *
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }
}
