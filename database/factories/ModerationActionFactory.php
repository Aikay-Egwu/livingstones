<?php

namespace Database\Factories;

use App\Enums\ModerationAction as ModerationActionEnum;
use App\Models\ModerationAction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModerationAction>
 */
class ModerationActionFactory extends Factory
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
            'action' => ModerationActionEnum::Suspend,
            'reason' => fake()->sentence(),
            'ends_at' => now()->addWeek(),
            'actor_id' => User::factory()->admin(),
        ];
    }
}
