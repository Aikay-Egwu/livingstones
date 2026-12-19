<?php

namespace Database\Factories;

use App\Models\NewsletterCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterCampaign>
 */
class NewsletterCampaignFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject' => fake()->sentence(6),
            'body' => fake()->paragraphs(3, true),
            'status' => NewsletterCampaign::STATUS_DRAFT,
            'recipients_count' => 0,
            'sent_at' => null,
        ];
    }

    /**
     * Mark the campaign as already dispatched.
     */
    public function sent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => NewsletterCampaign::STATUS_SENT,
            'recipients_count' => fake()->numberBetween(10, 400),
            'sent_at' => now(),
        ]);
    }
}
