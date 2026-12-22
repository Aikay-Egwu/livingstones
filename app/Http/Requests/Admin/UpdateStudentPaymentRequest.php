<?php

namespace App\Http\Requests\Admin;

use App\Support\StudentPayments;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates an administrator's manual update to a student's monthly payment.
 */
class UpdateStudentPaymentRequest extends FormRequest
{
    /**
     * Only administrators with payment access may record monthly payments.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-payments') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'billing_month' => ['required', 'string', 'regex:'.StudentPayments::MONTH_PATTERN],
            'status' => ['required', Rule::in(['paid', 'pending', 'failed', 'unpaid'])],
            'amount' => ['required_unless:status,unpaid', 'nullable', 'numeric', 'min:0', 'max:100000'],
            'paid_at' => ['exclude_unless:status,paid', 'required_if:status,paid', 'nullable', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
