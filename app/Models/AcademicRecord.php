<?php

namespace App\Models;

use Database\Factories\AcademicRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A logged academic milestone for a child, recorded from assessments.
 *
 * @property int $id
 * @property int $child_id
 * @property int|null $assessment_submission_id
 * @property string $title
 * @property string|null $summary
 * @property Carbon $recorded_on
 */
#[Fillable(['child_id', 'assessment_submission_id', 'title', 'summary', 'recorded_on'])]
class AcademicRecord extends Model
{
    /** @use HasFactory<AcademicRecordFactory> */
    use HasFactory;

    /**
     * Cast the recorded date.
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
     * The child this record belongs to.
     *
     * @return BelongsTo<Child, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /**
     * The submission that produced this record, when applicable.
     *
     * @return BelongsTo<AssessmentSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssessmentSubmission::class, 'assessment_submission_id');
    }
}
