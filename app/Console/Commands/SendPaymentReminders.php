<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\ChildPayment;
use App\Notifications\PaymentReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

/**
 * Daily sweep that reminds parents about failed child payments. Each payment is
 * only reminded once so parents are not spammed.
 */
class SendPaymentReminders extends Command
{
    /**
     * @var string
     */
    protected $signature = 'payments:send-reminders';

    /**
     * @var string
     */
    protected $description = 'Notify parents about child payments that failed and need attention';

    /**
     * Notify each parent with a failed, not-yet-reminded payment.
     */
    public function handle(): int
    {
        $sent = 0;

        ChildPayment::query()
            ->where('status', PaymentStatus::Failed->value)
            ->whereNull('reminded_at')
            ->with(['child', 'user'])
            ->chunkById(100, function (Collection $payments) use (&$sent): void {
                foreach ($payments as $payment) {
                    $payment->user?->notify(new PaymentReminderNotification(
                        $payment->child?->fullName() ?? __('your child'),
                        $payment->formattedAmount(),
                        strtoupper($payment->currency),
                    ));

                    // Mark it so a later run does not remind again.
                    $payment->forceFill(['reminded_at' => now()])->save();
                    $sent++;
                }
            });

        $this->info("Sent {$sent} payment reminder(s).");

        return self::SUCCESS;
    }
}
