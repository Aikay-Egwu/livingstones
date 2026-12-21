<?php

namespace Database\Factories;

use App\Models\NewsletterSegment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NewsletterSegment>
 */
class NewsletterSegmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var string $name */
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'tag' => null,
            'status' => null,
            'role' => null,
        ];
    }

    /**
     * Restrict the segment to confirmed subscribers carrying a tag.
     */
    public function tagged(string $tag): static
    {
        return $this->state(fn () => ['tag' => $tag, 'status' => 'confirmed']);
    }
}
