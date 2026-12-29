<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\ClassRoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A class children are grouped into, defined by an age range, monthly fee, and schedule.
 *
 * @property int $id
 * @property string $name
 * @property int $min_age
 * @property int $max_age
 * @property string $fees
 * @property string|null $whatsapp_group
 * @property int|null $teacher_id
 * @property array<int, array{day: string, start_time: string, end_time: string}>|null $schedule
 * @property int $capacity
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'min_age', 'max_age', 'fees', 'whatsapp_group', 'teacher_id', 'schedule', 'capacity', 'is_active'])]
class ClassRoom extends Model
{
    /** @use HasFactory<ClassRoomFactory> */
    use Auditable, HasFactory;

    /**
     * The table name avoids clashing with the reserved PHP `class` keyword.
     *
     * @var string
     */
    protected $table = 'classes';

    /**
     * Cast the schedule structure and active flag.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schedule' => 'array',
            'is_active' => 'boolean',
            'fees' => 'decimal:2',
        ];
    }

    /**
     * The monthly class fee in minor currency units.
     */
    public function feeCents(): int
    {
        return (int) round(((float) $this->fees) * 100);
    }

    /**
     * The staff member or administrator leading the class.
     *
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * Children currently assigned to this class.
     *
     * @return HasMany<Child, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'class_id');
    }

    /**
     * Teachings delivered to this class.
     *
     * @return BelongsToMany<Teaching, $this>
     */
    public function teachings(): BelongsToMany
    {
        return $this->belongsToMany(Teaching::class, 'class_teaching', 'class_id', 'teaching_id');
    }

    /**
     * Habits (daily tasks) assigned to this class.
     *
     * @return BelongsToMany<Habit, $this>
     */
    public function habits(): BelongsToMany
    {
        return $this->belongsToMany(Habit::class, 'class_habit', 'class_id', 'habit_id');
    }

    /**
     * Restrict the query to classes that are currently running.
     *
     * @param  Builder<ClassRoom>  $query
     * @return Builder<ClassRoom>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
