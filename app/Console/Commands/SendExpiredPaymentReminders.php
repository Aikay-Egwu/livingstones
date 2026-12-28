<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Models\PaymentReminder;
use App\Notifications\ExpiredPaymentReminderNotification;
use App\Support\MembershipFees;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

/**
 * Sweeps once a day for the most recently ended month and reminds each parent
 * once per child and month when no payment was recorded for it. Limiting the
 * sweep to that month avoids a backlog of historical reminders on rollout.
 */
class SendExpiredPaymentReminders extends Command
{
    /**
     * @var string
     */
    protected $signature = 'payments:send-expired-reminders';

    /**
     * @var string
     */
    protected $description = 'Notify parents about monthly student payments that have expired';

    /**
     * Send a reminder for each child whose previous month has no payment record.
     */
    public function handle(): int
    {
        $currentMonth = CarbonImmutable::now()->startOfMonth();
        $expiredMonth = $currentMonth->subMonthNoOverflow();
        $monthKey = $expiredMonth->format('Y-m');
        $sent = 0;

        Child::query()
            ->where('created_at', '<', $currentMonth)
            ->whereDoesntHave('payments', fn ($query) => $query->where('billing_month', $monthKey))
            ->whereDoesntHave('paymentReminders', fn ($query) => $query->where('billing_month', $monthKey))
            ->with(['user', 'classRoom'])
            ->chunkById(100, function (Collection $children) use (&$sent, $expiredMonth, $monthKey): void {
                foreach ($children as $child) {
                    $parent = $child->user;

                    if ($parent === null) {
                        continue;
                    }

                    $parent->notify(new ExpiredPaymentReminderNotification(
                        $child->fullName(),
                        [$expiredMonth->format('F Y')],
                        MembershipFees::money(MembershipFees::forChild($child)),
                        strtoupper((string) config('services.stripe.currency', 'gbp')),
                    ));

                    PaymentReminder::create([
                        'child_id' => $child->id,
                        'billing_month' => $monthKey,
                        'sent_at' => now(),
                    ]);

                    $sent++;
                }
            });

        $this->info("Sent {$sent} expired-payment reminder(s) for {$expiredMonth->format('F Y')}.");

        return self::SUCCESS;
    }
}
