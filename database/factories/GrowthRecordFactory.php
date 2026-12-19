<?php

namespace Database\Factories;

use App\Models\GrowthArea;
use App\Models\GrowthRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GrowthRecord>
 */
class GrowthRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'growth_area_id' => GrowthArea::factory(),
            'recorded_by_id' => User::factory()->staff(),
            'score' => fake()->numberBetween(1, 5),
            'notes' => fake()->optional()->sentence(),
            'recorded_on' => fake()->dateTimeBetween('-1 year', 'now'),
        ];
    }
}
