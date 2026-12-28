<?php

namespace App\Http\Requests\Portal;

use App\Enums\PaymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a per-child payment started from the member portal. Ownership of
 * the chosen child is checked by the controller against the policy.
 */
class ChildPaymentRequest extends FormRequest
{
    /**
     * Any authenticated member may attempt a payment; the controller enforces ownership.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'child_id' => ['required', 'integer', Rule::exists('children', 'id')],
            'type' => ['required', Rule::enum(PaymentType::class)],
            // Amount in whole currency units, e.g. 20.00.
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100000'],
        ];
    }
}
