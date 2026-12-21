<?php

namespace App\Models;

use Database\Factories\HabitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A configurable habit tracked on the student accountability calendar.
 */
#[Fillable(['name', 'slug', 'description', 'sort_order'])]
class Habit extends Model
{
    /** @use HasFactory<HabitFactory> */
    use HasFactory;

    /**
     * The marks recorded against this habit.
     *
     * @return HasMany<HabitMark, $this>
     */
    public function marks(): HasMany
    {
        return $this->hasMany(HabitMark::class);
    }

    /**
     * Classes this habit is assigned to.
     *
     * @return BelongsToMany<ClassRoom, $this>
     */
    public function classRooms(): BelongsToMany
    {
        return $this->belongsToMany(ClassRoom::class, 'class_habit', 'habit_id', 'class_id');
    }
}
