<?php

namespace App\Models;

use App\Enums\QuestionType;
use Database\Factories\AssessmentQuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A single question within an assessment.
 *
 * @property int $id
 * @property int $assessment_id
 * @property QuestionType $type
 * @property string $prompt
 * @property int $points
 * @property array{choices: array<int, string>, correct: int}|null $options
 * @property int $sort_order
 * @property int|null $max_file_kb
 * @property string|null $accepted_types
 */
#[Fillable(['assessment_id', 'type', 'prompt', 'points', 'options', 'sort_order', 'max_file_kb', 'accepted_types'])]
class AssessmentQuestion extends Model
{
    /** @use HasFactory<AssessmentQuestionFactory> */
    use HasFactory;

    /**
     * Cast the type enum and the options structure.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'options' => 'array',
            'points' => 'integer',
            'sort_order' => 'integer',
            'max_file_kb' => 'integer',
        ];
    }

    /**
     * The assessment this question belongs to.
     *
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * Answers parents have submitted for this question.
     *
     * @return HasMany<AssessmentAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(AssessmentAnswer::class);
    }
}
