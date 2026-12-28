<?php

namespace App\Http\Controllers\Portal;

use App\Actions\StartChildPayment;
use App\Enums\PaymentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\ChildPaymentRequest;
use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\PaymentMethod;
use App\Services\StripeGateway;
use App\Support\MembershipFees;
use App\Support\StudentPayments;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Per-child payments for signed-in parents: history, checkout, and saved cards.
 */
class PaymentController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly StripeGateway $stripe) {}

    /**
     * Show payment history for the member's children plus their saved cards.
     */
    public function index(Request $request): Response
    {
        $parent = $request->user();
        $fallbackFee = MembershipFees::perChildCents();

        // Eager load payments so the list needs one extra query, not one per child.
        $children = $parent->children()
            ->with(['classRoom', 'payments' => fn ($query) => $query->latest()])
            ->orderBy('first_name')
            ->get();

        $methods = $parent->paymentMethods()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return Inertia::render('portal/payments', [
            'children' => $children->map(fn (Child $child) => [
                'id' => $child->id,
                'name' => $child->fullName(),
                'monthly_fee' => $child->classRoom !== null
                    ? $child->classRoom->fees
                    : ($fallbackFee > 0 ? MembershipFees::money($fallbackFee) : null),
                'payments' => $child->payments->map(fn (ChildPayment $payment) => [
                    'id' => $payment->id,
                    'amount' => $payment->formattedAmount(),
                    'currency' => strtoupper($payment->currency),
                    'type' => $payment->type->value,
                    'type_label' => $payment->type->label(),
                    'status' => $payment->status->value,
                    'status_label' => $payment->status->label(),
                    'paid_at' => $payment->paid_at?->toDateString(),
                    'billing_month_label' => $payment->billing_month !== null
                        ? StudentPayments::parseMonth($payment->billing_month)->format('F Y')
                        : null,
                    'receipt_url' => $payment->receipt_url,
                ]),
            ]),
            'paymentMethods' => $methods->map(fn (PaymentMethod $method) => [
                'id' => $method->id,
                'label' => $method->label(),
                'exp_month' => $method->exp_month,
                'exp_year' => $method->exp_year,
                'is_default' => $method->is_default,
            ]),
            'membership' => MembershipFees::summary($parent),
            'configured' => $this->stripe->isConfigured(),
        ]);
    }

    /**
     * Start a Stripe Checkout session for a one-time or monthly child payment.
     */
    public function checkout(ChildPaymentRequest $request, StartChildPayment $start): SymfonyResponse
    {
        $data = $request->validated();
        $child = Child::findOrFail((int) $data['child_id']);

        // Re-check ownership now that the child has been resolved.
        $this->authorize('view', $child);

        $type = PaymentType::from($data['type']);
        $amountCents = (int) round(((float) $data['amount']) * 100);
        $fee = $type === PaymentType::Recurring ? MembershipFees::forChild($child) : 0;

        if ($type === PaymentType::Recurring && ($child->classRoom !== null || $fee > 0)) {
            if ($fee < 1 || $amountCents !== $fee) {
                throw ValidationException::withMessages([
                    'amount' => $fee < 1
                        ? __('This class has no monthly fee set up for online payments. Please contact us.')
                        : __('The monthly fee for this :scope is :currency :amount.', [
                            'scope' => $child->classRoom !== null ? __('class') : __('child'),
                            'currency' => strtoupper((string) config('services.stripe.currency', 'gbp')),
                            'amount' => MembershipFees::money($fee),
                        ]),
                ]);
            }
        } elseif ($amountCents < 100) {
            throw ValidationException::withMessages([
                'amount' => __('The amount must be at least 1.00.'),
            ]);
        }

        $url = $start->handle($request->user(), $child, $type, $amountCents);

        // Without keys we cannot take payments yet.
        if ($url === null) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => __('Card payments are not available yet. Please contact us to arrange your contribution.'),
            ]);

            return back();
        }

        // Hand the browser off to Stripe's hosted checkout page.
        return Inertia::location($url);
    }

    /**
     * Start a Stripe Checkout session that saves a card without charging it.
     */
    public function addCard(Request $request): SymfonyResponse
    {
        if (! $this->stripe->isConfigured()) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => __('Card payments are not available yet.'),
            ]);

            return back();
        }

        $url = $this->stripe->createSetupCheckout(
            $request->user(),
            route('portal.payments.success'),
            route('portal.payments.index'),
        );

        return Inertia::location($url);
    }

    /**
     * Landing page shown after a successful Stripe checkout.
     */
    public function success(): RedirectResponse
    {
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thank you! Your payment is being confirmed.'),
        ]);

        return redirect()->route('portal.payments.index');
    }

    /**
     * Mark one of the member's saved cards as the default.
     */
    public function setDefault(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $this->authorize('update', $paymentMethod);

        // Exactly one card stays default, so clear the rest inside a transaction.
        DB::transaction(function () use ($request, $paymentMethod): void {
            $request->user()?->paymentMethods()->update(['is_default' => false]);
            $paymentMethod->update(['is_default' => true]);
        });

        return back();
    }

    /**
     * Remove a saved card locally and from Stripe.
     */
    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        $this->authorize('delete', $paymentMethod);

        if ($this->stripe->isConfigured()) {
            $this->stripe->detachPaymentMethod($paymentMethod->stripe_payment_method_id);
        }

        $paymentMethod->delete();

        return back();
    }
}
