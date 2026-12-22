<?php

namespace Database\Factories;

use App\Enums\PaymentSource;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChildPayment>
 */
class ChildPaymentFactory extends Factory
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
            'user_id' => User::factory(),
            'amount' => fake()->numberBetween(500, 20000),
            'currency' => 'gbp',
            'type' => PaymentType::OneTime,
            'status' => PaymentStatus::Succeeded,
            'source' => PaymentSource::Stripe,
            'stripe_payment_intent_id' => 'pi_'.fake()->unique()->uuid(),
            'stripe_subscription_id' => null,
            'paid_at' => now(),
            'receipt_url' => null,
            'reminded_at' => null,
        ];
    }

    /**
     * Mark the payment as a recurring monthly commitment.
     */
    public function recurring(): static
    {
        return $this->state(fn () => [
            'type' => PaymentType::Recurring,
            'stripe_subscription_id' => 'sub_'.fake()->unique()->uuid(),
            'stripe_payment_intent_id' => null,
        ]);
    }

    /**
     * Mark the payment as failed.
     */
    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Failed,
            'paid_at' => null,
        ]);
    }
}
