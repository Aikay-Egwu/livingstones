<?php

namespace Database\Factories;

use App\Models\Teaching;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Teaching>
 */
class TeachingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 9999),
            'category' => fake()->randomElement(['Bible Stories', 'Discipleship', 'Prayer', 'Character']),
            'scripture' => fake()->randomElement(['Psalm 127:3', 'Proverbs 22:6', 'Joshua 1:9']),
            'summary' => fake()->sentence(12),
            'body' => fake()->paragraphs(4, true),
            'video_url' => null,
            'published_at' => fake()->dateTimeBetween('-6 months', 'now'),
            'is_featured' => false,
        ];
    }

    /**
     * Mark the teaching as a draft (not yet published).
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'published_at' => null,
        ]);
    }
}
