<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\AssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An assessment attached to a teaching, containing ordered questions.
 *
 * @property int $id
 * @property int $teaching_id
 * @property string $title
 * @property string|null $instructions
 * @property Carbon|null $due_at
 * @property bool $is_published
 * @property-read int|null $questions_count
 */
#[Fillable(['teaching_id', 'title', 'instructions', 'due_at', 'is_published'])]
class Assessment extends Model
{
    /** @use HasFactory<AssessmentFactory> */
    use Auditable, HasFactory;

    /**
     * Cast the deadline and published flag.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    /**
     * The teaching this assessment belongs to.
     *
     * @return BelongsTo<Teaching, $this>
     */
    public function teaching(): BelongsTo
    {
        return $this->belongsTo(Teaching::class);
    }

    /**
     * The questions that make up this assessment, in display order.
     *
     * @return HasMany<AssessmentQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Submissions of this assessment by children.
     *
     * @return HasMany<AssessmentSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(AssessmentSubmission::class);
    }
}
