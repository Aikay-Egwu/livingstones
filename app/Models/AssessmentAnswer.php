<?php

namespace App\Models;

use Database\Factories\AssessmentAnswerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single answer within an assessment submission.
 *
 * @property int $id
 * @property int $assessment_submission_id
 * @property int $assessment_question_id
 * @property string|null $answer_text
 * @property int|null $selected_option
 * @property string|null $file_path
 */
#[Fillable(['assessment_submission_id', 'assessment_question_id', 'answer_text', 'selected_option', 'file_path'])]
class AssessmentAnswer extends Model
{
    /** @use HasFactory<AssessmentAnswerFactory> */
    use HasFactory;

    /**
     * Cast the selected option index.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selected_option' => 'integer',
        ];
    }

    /**
     * The submission this answer belongs to.
     *
     * @return BelongsTo<AssessmentSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssessmentSubmission::class, 'assessment_submission_id');
    }

    /**
     * The question being answered.
     *
     * @return BelongsTo<AssessmentQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(AssessmentQuestion::class, 'assessment_question_id');
    }
}
