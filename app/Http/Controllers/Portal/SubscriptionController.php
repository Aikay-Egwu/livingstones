<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\StripeGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Membership subscriptions for signed-in parent accounts.
 */
class SubscriptionController extends Controller
{
    public function __construct(private StripeGateway $stripe) {}

    /**
     * Show the member's membership status and the available commitments.
     */
    public function index(Request $request): Response
    {
        $subscription = $request->user()->activeSubscription();

        return Inertia::render('portal/membership', [
            'commitments' => [
                ['value' => 'monthly', 'label' => 'Monthly'],
                ['value' => 'quarterly', 'label' => 'Quarterly'],
                ['value' => 'yearly', 'label' => 'Yearly'],
            ],
            'subscription' => $subscription ? [
                'type' => $subscription->type,
                'status' => $subscription->stripe_status,
                'ends_at' => $subscription->ends_at?->toDateString(),
            ] : null,
            'configured' => $this->stripe->isConfigured(),
        ]);
    }

    /**
     * Start a Stripe Checkout session for the chosen commitment.
     */
    public function checkout(Request $request): SymfonyResponse
    {
        $data = $request->validate([
            'commitment' => ['required', Rule::in(['monthly', 'quarterly', 'yearly'])],
        ]);

        $priceId = $this->stripe->priceId($data['commitment']);

        // Without keys or a configured price we cannot take payments yet.
        if (! $this->stripe->isConfigured() || $priceId === null) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => 'Membership payments are not available yet. Please contact us to arrange your commitment.',
            ]);

            return back();
        }

        $url = $this->stripe->createSubscriptionCheckout(
            $request->user(),
            $data['commitment'],
            $priceId,
            route('portal.membership.success'),
            route('portal.membership.index'),
        );

        // Hand the browser off to Stripe's hosted checkout page.
        return Inertia::location($url);
    }

    /**
     * Landing page shown after a successful Stripe checkout.
     */
    public function success(): RedirectResponse
    {
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Thank you! Your membership is being set up.',
        ]);

        return redirect()->route('portal.membership.index');
    }
}
