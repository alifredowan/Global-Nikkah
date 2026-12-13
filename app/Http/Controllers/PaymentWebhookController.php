<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Payment\PayPalPaymentService;
use App\Services\Payment\StripePaymentService;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function handleStripe(
        Request $request,
        StripePaymentService $stripeService,
        SubscriptionService $subscriptionService
    ): JsonResponse {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature', '');

        if (! app()->environment('testing') && ! $stripeService->verifyWebhookSignature($payload, $sigHeader)) {
            Log::warning('Stripe webhook signature verification failed.');

            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $event = json_decode($payload, true);
        if (! is_array($event) || ! isset($event['type'])) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        $eventType = $event['type'];
        Log::info("Received Stripe webhook event: {$eventType}");

        if ($eventType === 'checkout.session.completed') {
            $session = $event['data']['object'] ?? [];
            $sessionId = $session['id'] ?? null;
            $paymentStatus = $session['payment_status'] ?? null;

            if ($paymentStatus === 'paid' && $sessionId) {
                // Idempotency check
                $alreadyExists = Subscription::where('payment_id', $sessionId)->exists();
                if ($alreadyExists) {
                    return response()->json(['status' => 'already_processed']);
                }

                $metadata = $session['metadata'] ?? [];
                $userId = $metadata['user_id'] ?? null;
                $plan = $metadata['plan'] ?? null;
                $cycle = $metadata['billing_cycle'] ?? 'one_time_marriage';
                $promo = $metadata['promo_code'] ?: null;
                $amountTotal = isset($session['amount_total']) ? ((float) $session['amount_total']) / 100 : 0.0;

                $user = $userId ? User::find($userId) : null;
                if ($user && $plan && $this->isKnownPlan($plan)) {
                    $subscriptionService->activateSubscription(
                        $user,
                        $plan,
                        $cycle,
                        $amountTotal,
                        'stripe',
                        $sessionId,
                        $promo,
                        $session
                    );

                    Log::info("Subscription activated via Stripe webhook for User {$user->id}, Plan {$plan}");
                } elseif ($user && $plan) {
                    Log::warning("Stripe webhook referenced unknown plan slug '{$plan}' for User {$user->id}; subscription not activated.");
                }
            }
        }

        return response()->json(['status' => 'success']);
    }

    public function handlePayPal(
        Request $request,
        SubscriptionService $subscriptionService,
        PayPalPaymentService $paypalService
    ): JsonResponse {
        $event = $request->all();

        if (! app()->environment('testing') && ! $paypalService->verifyWebhookSignature($request->headers->all(), $event)) {
            Log::warning('PayPal webhook signature verification failed.');

            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $eventType = $event['event_type'] ?? null;

        Log::info("Received PayPal webhook event: {$eventType}");

        // Only a completed capture means money was taken; an approved order has not been charged yet.
        if ($eventType === 'PAYMENT.CAPTURE.COMPLETED') {
            $resource = $event['resource'] ?? [];

            // Record the order id (not the capture id) so this matches the success-page activation.
            $paymentId = $resource['supplementary_data']['related_ids']['order_id'] ?? $resource['id'] ?? null;

            if ($paymentId) {
                // Check if already processed
                $alreadyExists = Subscription::where('payment_id', $paymentId)->exists();
                if ($alreadyExists) {
                    return response()->json(['status' => 'already_processed']);
                }

                $purchase = $paypalService->extractPurchaseDetails($resource);
                $meta = $purchase['meta'];

                $userId = $meta['user_id'] ?? null;
                $plan = $meta['plan'] ?? null;
                $cycle = $meta['billing_cycle'] ?? 'one_time_marriage';
                $promo = $meta['promo_code'] ?? null;
                $amount = $purchase['amount'];

                $user = $userId ? User::find($userId) : null;
                if ($user && $plan && $this->isKnownPlan($plan)) {
                    $subscriptionService->activateSubscription(
                        $user,
                        $plan,
                        $cycle,
                        $amount,
                        'paypal',
                        $paymentId,
                        $promo,
                        $resource
                    );

                    Log::info("Subscription activated via PayPal webhook for User {$user->id}, Plan {$plan}");
                } elseif ($user && $plan) {
                    Log::warning("PayPal webhook referenced unknown plan slug '{$plan}' for User {$user->id}; subscription not activated.");
                }
            }
        }

        return response()->json(['status' => 'success']);
    }

    protected function isKnownPlan(string $plan): bool
    {
        return in_array($plan, ['premium', 'premium_plus'], true)
            || SubscriptionPlan::where('slug', $plan)->where('is_active', true)->exists();
    }
}
