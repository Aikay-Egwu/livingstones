<?php

namespace Database\Factories;

use App\Models\Child;
use App\Models\Habit;
use App\Models\HabitMark;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HabitMark>
 */
class HabitMarkFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'child_id' => Child::factory(),
            'habit_id' => Habit::factory(),
            'marked_by_id' => User::factory(),
            'date' => now()->toDateString(),
        ];
    }
}
