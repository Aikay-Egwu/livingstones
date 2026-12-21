<?php

namespace App\Models;

use Database\Factories\HabitMarkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A habit completed by a child on a specific day.
 *
 * @property int $id
 * @property int $child_id
 * @property int $habit_id
 * @property int|null $marked_by_id
 * @property Carbon $date
 */
#[Fillable(['child_id', 'habit_id', 'marked_by_id', 'date'])]
class HabitMark extends Model
{
    /** @use HasFactory<HabitMarkFactory> */
    use HasFactory;

    /**
     * Cast the marked day.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * The child the habit was completed by.
     *
     * @return BelongsTo<Child, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /**
     * The habit that was completed.
     *
     * @return BelongsTo<Habit, $this>
     */
    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }

    /**
     * The parent or guardian who marked the habit.
     *
     * @return BelongsTo<User, $this>
     */
    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by_id');
    }
}
