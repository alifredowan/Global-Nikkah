<?php

namespace App\Http\Controllers;

use App\Models\DiscountCode;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\Payment\PayPalPaymentService;
use App\Services\Payment\StripePaymentService;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    /**
     * @var list<string>
     */
    private const BILLING_CYCLES = ['one_time_marriage', 'monthly', 'annual'];

    public function pricing(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user?->isWali()) {
            return redirect()->route('wali.dashboard')->with('info', 'Guardian (Wali) accounts are 100% free on Global Nikkah. You do not require a paid subscription.');
        }

        $plans = SubscriptionPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('monthly_price')
            ->get();

        if ($plans->isEmpty()) {
            $plans = collect([
                new SubscriptionPlan(Subscription::getPlanDetails('free')),
                new SubscriptionPlan(Subscription::getPlanDetails('premium')),
                new SubscriptionPlan(Subscription::getPlanDetails('premium_plus')),
            ]);
        }

        $currentPlan = $user?->plan;

        return view('subscription.pricing', compact('plans', 'currentPlan'));
    }

    public function checkout(
        string $plan,
        StripePaymentService $stripeService,
        PayPalPaymentService $paypalService
    ): View|RedirectResponse {
        $user = Auth::user();

        if ($user?->isWali()) {
            return redirect()->route('wali.dashboard')->with('info', 'Guardian (Wali) accounts are 100% free on Global Nikkah. You do not require a paid subscription.');
        }

        $planModel = SubscriptionPlan::where('slug', $plan)
            ->where('is_active', true)
            ->first();

        $stripeEnabled = $stripeService->isEnabled();
        $stripeConfigured = $stripeService->isConfigured();
        $paypalEnabled = $paypalService->isEnabled();
        $paypalConfigured = $paypalService->isConfigured();
        $simulatedEnabled = $this->isSimulatedPaymentAllowed();

        if (! $planModel || $planModel->isFree()) {
            if ($this->isPurchasableLegacyPlan($plan)) {
                $planDetails = Subscription::getPlanDetails($plan);

                return view('subscription.checkout', compact('plan', 'planDetails', 'stripeEnabled', 'stripeConfigured', 'paypalEnabled', 'paypalConfigured', 'simulatedEnabled'));
            }

            return redirect()->route('subscription.pricing')->with('error', 'Invalid or inactive plan selected for checkout.');
        }

        $planDetails = $planModel->toLegacyPlanDetails();

        return view('subscription.checkout', compact('plan', 'planModel', 'planDetails', 'stripeEnabled', 'stripeConfigured', 'paypalEnabled', 'paypalConfigured', 'simulatedEnabled'));
    }

    public function validatePromo(Request $request): JsonResponse
    {
        $request->validate([
            'promo_code' => ['required', 'string'],
            'plan' => ['required', 'string'],
            'billing_cycle' => ['nullable', 'string'],
        ]);

        $user = Auth::user();
        $plan = $request->input('plan');
        $cycle = $request->input('billing_cycle', 'one_time_marriage') ?: 'one_time_marriage';

        $planModel = SubscriptionPlan::where('slug', $plan)->where('is_active', true)->first();
        $planDetails = $planModel ? $planModel->toLegacyPlanDetails() : Subscription::getPlanDetails($plan);

        $basePrice = $cycle === 'annual' && isset($planDetails['annual_price']) && $planDetails['annual_price'] > 0
            ? (float) $planDetails['annual_price']
            : (float) ($planDetails['one_time_price'] ?? $planDetails['monthly_price'] ?? 0.0);

        $discount = DiscountCode::where('code', strtoupper(trim($request->promo_code)))->first();

        if (! $discount) {
            return response()->json([
                'valid' => false,
                'message' => 'Invalid promotional code.',
            ], 422);
        }

        $validity = $discount->checkValidity($user, $plan);

        if (! $validity['valid']) {
            return response()->json([
                'valid' => false,
                'message' => $validity['reason'],
            ], 422);
        }

        $discountPercentage = $discount->discount_percentage;
        $discountAmount = round(($basePrice * $discountPercentage) / 100, 2);
        $finalPrice = max(0, round($basePrice - $discountAmount, 2));

        return response()->json([
            'valid' => true,
            'code' => $discount->code,
            'discount_percentage' => $discountPercentage,
            'discount_amount' => $discountAmount,
            'original_price' => $basePrice,
            'final_price' => $finalPrice,
            'message' => "Success! {$discountPercentage}% discount applied to {$planDetails['name']}.",
        ]);
    }

    public function process(
        Request $request,
        StripePaymentService $stripeService,
        PayPalPaymentService $paypalService,
        SubscriptionService $subscriptionService
    ): RedirectResponse {
        $request->validate([
            'plan' => ['required', 'string'],
            'billing_cycle' => ['nullable', 'string', 'in:'.implode(',', self::BILLING_CYCLES)],
            'promo_code' => ['nullable', 'string'],
            'payment_method' => ['nullable', 'string', 'in:stripe,paypal,simulated'],
        ]);

        $billingCycle = $request->input('billing_cycle', 'one_time_marriage') ?: 'one_time_marriage';
        $user = Auth::user();

        if ($user?->isWali()) {
            return redirect()->route('wali.dashboard')->with('info', 'Guardian (Wali) accounts are 100% free on Global Nikkah. You do not require a paid subscription.');
        }

        $planModel = SubscriptionPlan::where('slug', $request->plan)
            ->where('is_active', true)
            ->first();

        if (! $planModel && ! $this->isPurchasableLegacyPlan($request->plan)) {
            return redirect()->route('subscription.pricing')->with('error', 'Selected membership package does not exist or is inactive.');
        }

        $pricing = $subscriptionService->calculatePricing(
            $request->plan,
            $billingCycle,
            $request->promo_code,
            $user
        );

        if ($request->filled('promo_code') && ! $pricing['applied_promo']) {
            return back()->withErrors(['promo_code' => 'The entered promo code is invalid or not applicable.'])->withInput();
        }

        $paymentMethod = $request->input('payment_method', 'simulated');
        $finalPrice = $pricing['final_price'];
        $planName = $pricing['plan_name'];

        // If price is 0 (e.g. 100% promo discount or free plan), instantly activate
        if ($finalPrice <= 0) {
            $subscriptionService->activateSubscription(
                $user,
                $request->plan,
                $billingCycle,
                0.00,
                'free_promo',
                'promo_'.uniqid(),
                $pricing['applied_promo']?->code
            );

            return redirect()->route('subscription.pricing')->with('success', "Congratulations! {$planName} membership activated successfully!");
        }

        // Stripe Checkout Flow
        if ($paymentMethod === 'stripe') {
            if (! $stripeService->isEnabled()) {
                return back()->withErrors(['payment' => 'Stripe payment method is currently disabled by administrator.'])->withInput();
            }

            if ($stripeService->isConfigured()) {
                $session = $stripeService->createCheckoutSession(
                    $user,
                    $request->plan,
                    $planName,
                    $finalPrice,
                    $billingCycle,
                    $pricing['applied_promo']?->code
                );

                if ($session['success'] && ! empty($session['url'])) {
                    return redirect()->away($session['url']);
                }

                return back()->withErrors(['payment' => $session['error'] ?? 'Unable to connect to Stripe checkout.'])->withInput();
            }

            // Fallback for development without API keys
            if (app()->environment(['local', 'testing'])) {
                $subscriptionService->activateSubscription(
                    $user,
                    $request->plan,
                    $billingCycle,
                    $finalPrice,
                    'stripe_simulated',
                    'stripe_sim_'.uniqid(),
                    $pricing['applied_promo']?->code
                );

                return redirect()->route('subscription.pricing')->with(
                    'success',
                    "Congratulations! Upgraded to {$planName} (Stripe Test/Dev Mode)!"
                );
            }

            return back()->withErrors(['payment' => 'Stripe is not currently configured.'])->withInput();
        }

        // PayPal Orders Flow
        if ($paymentMethod === 'paypal') {
            if (! $paypalService->isEnabled()) {
                return back()->withErrors(['payment' => 'PayPal payment method is currently disabled by administrator.'])->withInput();
            }

            if ($paypalService->isConfigured()) {
                $order = $paypalService->createOrder(
                    $user,
                    $request->plan,
                    $planName,
                    $finalPrice,
                    $billingCycle,
                    $pricing['applied_promo']?->code
                );

                if ($order['success'] && ! empty($order['url'])) {
                    return redirect()->away($order['url']);
                }

                return back()->withErrors(['payment' => $order['error'] ?? 'Unable to initiate PayPal order.'])->withInput();
            }

            // Fallback for development without API keys
            if (app()->environment(['local', 'testing'])) {
                $subscriptionService->activateSubscription(
                    $user,
                    $request->plan,
                    $billingCycle,
                    $finalPrice,
                    'paypal_simulated',
                    'paypal_sim_'.uniqid(),
                    $pricing['applied_promo']?->code
                );

                return redirect()->route('subscription.pricing')->with(
                    'success',
                    "Congratulations! Upgraded to {$planName} (PayPal Test/Dev Mode)!"
                );
            }

            return back()->withErrors(['payment' => 'PayPal is not currently configured.'])->withInput();
        }

        // Default: Simulated Instant Card (developer / demo mode only)
        if (! $this->isSimulatedPaymentAllowed()) {
            return back()->withErrors(['payment' => 'Developer / demo payment mode is currently disabled by administrator.'])->withInput();
        }

        $newSub = $subscriptionService->activateSubscription(
            $user,
            $request->plan,
            $billingCycle,
            $finalPrice,
            'card_simulated',
            'sim_'.uniqid(),
            $pricing['applied_promo']?->code
        );

        $successMessage = "Congratulations! You have successfully upgraded to {$planName}!";
        if ($pricing['applied_promo']) {
            $successMessage .= " (Promo code {$pricing['applied_promo']->code} applied: {$pricing['discount_percentage']}% off)";
        }

        return redirect()->route('subscription.pricing')->with('success', $successMessage);
    }

    public function stripeSuccess(
        Request $request,
        StripePaymentService $stripeService,
        SubscriptionService $subscriptionService
    ): RedirectResponse {
        $sessionId = $request->query('session_id');

        if (! $sessionId) {
            return redirect()->route('subscription.pricing')->with('error', 'Stripe checkout session ID missing.');
        }

        $verification = $stripeService->verifyCheckoutSession($sessionId);

        if (! $verification['success'] || ! $verification['paid']) {
            return redirect()->route('subscription.pricing')->with('error', 'Payment could not be verified with Stripe. Please contact support if you were charged.');
        }

        $session = $verification['data'];
        $metadata = $session['metadata'] ?? [];
        $user = Auth::user();

        if ((int) ($metadata['user_id'] ?? 0) !== $user->id || empty($metadata['plan'])) {
            Log::warning('Stripe success callback did not match the signed-in user.', ['session_id' => $sessionId, 'user_id' => $user->id]);

            return redirect()->route('subscription.pricing')->with('error', 'This payment does not belong to your account. Please contact support if you were charged.');
        }

        $plan = $metadata['plan'];
        $amount = isset($session['amount_total']) ? ((float) $session['amount_total']) / 100 : 0.0;

        $subscriptionService->activateSubscription(
            $user,
            $plan,
            $metadata['billing_cycle'] ?? 'one_time_marriage',
            $amount,
            'stripe',
            $sessionId,
            ($metadata['promo_code'] ?? '') ?: null,
            $session
        );

        $planDetails = Subscription::getPlanDetails($plan);

        return redirect()->route('subscription.pricing')->with('success', "Payment successful! Welcome to {$planDetails['name']} via Stripe!");
    }

    public function paypalSuccess(
        Request $request,
        PayPalPaymentService $paypalService,
        SubscriptionService $subscriptionService
    ): RedirectResponse {
        $orderId = $request->query('token');

        if (! $orderId) {
            return redirect()->route('subscription.pricing')->with('error', 'PayPal transaction token missing.');
        }

        // Capture the order
        $capture = $paypalService->captureOrder($orderId);

        if (! $capture['success']) {
            // Check if already captured / completed
            $details = $paypalService->getOrderDetails($orderId);
            if (! $details['success'] || ($details['data']['status'] ?? '') !== 'COMPLETED') {
                return redirect()->route('subscription.pricing')->with('error', $capture['error'] ?? 'PayPal payment could not be completed.');
            }
            $captureData = $details['data'];
        } else {
            $captureData = $capture['data'];
        }

        $purchase = $paypalService->extractPurchaseDetails($captureData);

        // A minimal capture response omits the metadata, so fetch the full order once.
        if (empty($purchase['meta']['plan'])) {
            $details = $paypalService->getOrderDetails($orderId);
            if ($details['success']) {
                $captureData = $details['data'];
                $purchase = $paypalService->extractPurchaseDetails($captureData);
            }
        }

        $meta = $purchase['meta'];
        $user = Auth::user();

        if ((int) ($meta['user_id'] ?? 0) !== $user->id || empty($meta['plan'])) {
            Log::warning('PayPal success callback did not match the signed-in user.', ['order_id' => $orderId, 'user_id' => $user->id]);

            return redirect()->route('subscription.pricing')->with('error', 'This payment could not be matched to your account. Please contact support if you were charged.');
        }

        $subscriptionService->activateSubscription(
            $user,
            $meta['plan'],
            $meta['billing_cycle'] ?? 'one_time_marriage',
            $purchase['amount'],
            'paypal',
            $orderId,
            ($meta['promo_code'] ?? '') ?: null,
            $captureData
        );

        return redirect()->route('subscription.pricing')->with('success', 'Payment successful! Your membership has been activated via PayPal!');
    }

    /**
     * Demo payments are only available in local/testing, or when an administrator explicitly enables them.
     */
    private function isSimulatedPaymentAllowed(): bool
    {
        return app()->environment(['local', 'testing'])
            || (bool) PlatformSetting::get('simulated_payment_enabled', false);
    }

    /**
     * Built-in plans stay purchasable only while no database package overrides them,
     * so deactivating the package in the admin panel really takes it off sale.
     */
    private function isPurchasableLegacyPlan(string $plan): bool
    {
        return in_array($plan, ['premium', 'premium_plus'], true)
            && ! SubscriptionPlan::where('slug', $plan)->exists();
    }

    public function cancel(SubscriptionService $subscriptionService): RedirectResponse
    {
        $user = Auth::user();
        $subscriptionService->cancelSubscription($user);

        return redirect()->route('subscription.pricing')->with('info', 'Your subscription has been cancelled and downgraded to the Free tier (FR-5.4).');
    }
}
