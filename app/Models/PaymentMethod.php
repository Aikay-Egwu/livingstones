<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A saved card for a member. Stores only Stripe token ids and display metadata.
 *
 * @property int $id
 * @property int $user_id
 * @property string $stripe_payment_method_id
 * @property string|null $brand
 * @property string|null $last4
 * @property int|null $exp_month
 * @property int|null $exp_year
 * @property bool $is_default
 */
#[Fillable(['user_id', 'stripe_payment_method_id', 'brand', 'last4', 'exp_month', 'exp_year', 'is_default'])]
class PaymentMethod extends Model
{
    /** @use HasFactory<PaymentMethodFactory> */
    use Auditable, HasFactory;

    /**
     * Cast the default flag and expiry to their native types.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'exp_month' => 'integer',
            'exp_year' => 'integer',
        ];
    }

    /**
     * The member this card belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Human readable label such as "Visa •••• 4242".
     */
    public function label(): string
    {
        $brand = $this->brand !== null ? ucfirst($this->brand) : __('Card');

        return $this->last4 !== null
            ? "{$brand} •••• {$this->last4}"
            : $brand;
    }
}
