<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\SubmissionStatus;
use Database\Factories\AssessmentSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A child's submission of an assessment, including grading metadata.
 *
 * @property int $id
 * @property int $assessment_id
 * @property int $child_id
 * @property int|null $submitted_by_id
 * @property Carbon|null $submitted_at
 * @property SubmissionStatus $status
 * @property int|null $score
 * @property int|null $graded_by_id
 * @property Carbon|null $graded_at
 */
#[Fillable(['assessment_id', 'child_id', 'submitted_by_id', 'submitted_at', 'status', 'score', 'graded_by_id', 'graded_at'])]
class AssessmentSubmission extends Model
{
    /** @use HasFactory<AssessmentSubmissionFactory> */
    use Auditable, HasFactory;

    /**
     * Cast timestamps, the status enum, and the score.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'status' => SubmissionStatus::class,
            'score' => 'integer',
            'graded_at' => 'datetime',
        ];
    }

    /**
     * The assessment this submission answers.
     *
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * The child the submission was made for.
     *
     * @return BelongsTo<Child, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /**
     * The parent account that submitted the work.
     *
     * @return BelongsTo<User, $this>
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_id');
    }

    /**
     * The staff member who graded the submission, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function gradedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by_id');
    }

    /**
     * The answers that make up this submission.
     *
     * @return HasMany<AssessmentAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(AssessmentAnswer::class);
    }
}
