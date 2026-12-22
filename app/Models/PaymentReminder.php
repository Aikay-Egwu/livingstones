<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Records that an expired-payment reminder was sent for a child and month.
 *
 * @property int $id
 * @property int $child_id
 * @property string $billing_month
 * @property Carbon $sent_at
 */
#[Fillable(['child_id', 'billing_month', 'sent_at'])]
class PaymentReminder extends Model
{
    /**
     * Cast the sent timestamp.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    /**
     * The child whose payment expired.
     *
     * @return BelongsTo<Child, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }
}
