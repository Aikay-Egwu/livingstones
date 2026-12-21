<?php

namespace Database\Factories;

use App\Enums\NewsletterSendStatus;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSend;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NewsletterSend>
 */
class NewsletterSendFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campaign_id' => NewsletterCampaign::factory(),
            'subscriber_id' => NewsletterSubscriber::factory(),
            'token' => Str::random(40),
            'status' => NewsletterSendStatus::Pending,
            'sent_at' => null,
            'opened_at' => null,
            'clicked_at' => null,
            'error' => null,
        ];
    }

    /**
     * Mark the send as successfully delivered.
     */
    public function sent(): static
    {
        return $this->state(fn () => [
            'status' => NewsletterSendStatus::Sent,
            'sent_at' => now(),
        ]);
    }

    /**
     * Mark the send as failed with an error message.
     */
    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => NewsletterSendStatus::Failed,
            'error' => 'SMTP timeout',
        ]);
    }
}
