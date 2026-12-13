<?php

namespace Tests\Feature;

use App\Models\DiscountCode;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PAYPAL_API = 'https://api-m.sandbox.paypal.com';

    public function test_demo_payment_is_rejected_in_production_by_default(): void
    {
        $this->simulateProduction();
        $seeker = $this->createSeeker();

        $this->actingAs($seeker)
            ->post(route('subscription.process'), ['plan' => 'premium', 'payment_method' => 'simulated'])
            ->assertSessionHasErrors('payment');

        $this->actingAs($seeker)
            ->post(route('subscription.process'), ['plan' => 'premium'])
            ->assertSessionHasErrors('payment');

        $this->assertFalse($this->hasPaidPlan($seeker));
    }

    public function test_demo_payment_works_in_production_only_when_admin_enables_it(): void
    {
        $this->simulateProduction();
        PlatformSetting::set('simulated_payment_enabled', true, 'boolean', 'payment');
        $seeker = $this->createSeeker();

        $this->actingAs($seeker)
            ->post(route('subscription.process'), ['plan' => 'premium', 'payment_method' => 'simulated'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->hasPaidPlan($seeker));
    }

    public function test_deactivated_built_in_package_cannot_be_purchased(): void
    {
        SubscriptionPlan::updateOrCreate(['slug' => 'premium'], [
            'name' => 'Standard Nikah Pass',
            'monthly_price' => 49.00,
            'annual_price' => 49.00,
            'daily_profile_views' => 999999,
            'daily_interests' => 999999,
            'is_active' => false,
        ]);
        $seeker = $this->createSeeker();

        $this->actingAs($seeker)
            ->post(route('subscription.process'), ['plan' => 'premium', 'payment_method' => 'simulated'])
            ->assertRedirect(route('subscription.pricing'));

        $this->assertFalse($this->hasPaidPlan($seeker));
    }

    public function test_unknown_billing_cycle_is_rejected(): void
    {
        $seeker = $this->createSeeker();

        $this->actingAs($seeker)
            ->post(route('subscription.process'), ['plan' => 'premium', 'billing_cycle' => 'forever', 'payment_method' => 'simulated'])
            ->assertSessionHasErrors('billing_cycle');
    }

    public function test_promo_code_cannot_be_reused_by_the_same_user(): void
    {
        DiscountCode::create(['code' => 'HALAL20', 'discount_percentage' => 20, 'max_uses' => 100, 'times_used' => 0, 'is_active' => true]);
        $seeker = $this->createSeeker();

        $this->actingAs($seeker)
            ->post(route('subscription.process'), ['plan' => 'premium', 'payment_method' => 'simulated', 'promo_code' => 'HALAL20'])
            ->assertSessionHasNoErrors();

        $this->actingAs($seeker)
            ->post(route('subscription.process'), ['plan' => 'premium', 'payment_method' => 'simulated', 'promo_code' => 'halal20'])
            ->assertSessionHasErrors('promo_code');

        $this->assertSame(1, DiscountCode::where('code', 'HALAL20')->value('times_used'));
    }

    public function test_same_payment_activated_twice_creates_one_subscription_and_counts_promo_once(): void
    {
        DiscountCode::create(['code' => 'BARAKAH50', 'discount_percentage' => 50, 'max_uses' => 10, 'times_used' => 0, 'is_active' => true]);
        $seeker = $this->createSeeker();
        $service = app(SubscriptionService::class);

        $first = $service->activateSubscription($seeker, 'premium', 'one_time_marriage', 24.50, 'stripe', 'cs_test_dup', 'BARAKAH50');
        $second = $service->activateSubscription($seeker, 'premium', 'one_time_marriage', 24.50, 'stripe', 'cs_test_dup', 'BARAKAH50');

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Subscription::where('payment_id', 'cs_test_dup')->count());
        $this->assertSame(1, DiscountCode::where('code', 'BARAKAH50')->value('times_used'));
    }

    public function test_stripe_success_rejects_a_session_paid_by_another_user(): void
    {
        config(['services.stripe.secret' => 'sk_test_dummy']);
        $payer = $this->createSeeker();
        $attacker = $this->createSeeker();

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_other' => Http::response([
                'id' => 'cs_test_other',
                'payment_status' => 'paid',
                'amount_total' => 4900,
                'metadata' => ['user_id' => (string) $payer->id, 'plan' => 'premium', 'billing_cycle' => 'one_time_marriage', 'promo_code' => ''],
            ]),
        ]);

        $this->actingAs($attacker)
            ->get(route('subscription.stripe.success', ['session_id' => 'cs_test_other']))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('subscriptions', ['payment_id' => 'cs_test_other']);
    }

    public function test_paypal_success_reads_plan_and_amount_from_full_order_when_capture_response_is_minimal(): void
    {
        $this->configurePayPal();
        $seeker = $this->createSeeker();

        Http::fake([
            self::PAYPAL_API.'/v1/oauth2/token' => Http::response(['access_token' => 'token', 'expires_in' => 3600]),
            self::PAYPAL_API.'/v2/checkout/orders/ORDER-VIP/capture' => Http::response(['id' => 'ORDER-VIP', 'status' => 'COMPLETED']),
            self::PAYPAL_API.'/v2/checkout/orders/ORDER-VIP' => Http::response($this->paypalOrder('ORDER-VIP', $seeker, 'premium_plus', '99.00')),
        ]);

        $this->actingAs($seeker)
            ->get(route('subscription.paypal.success', ['token' => 'ORDER-VIP']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $seeker->id,
            'plan' => 'premium_plus',
            'payment_id' => 'ORDER-VIP',
            'amount_paid' => 99.00,
        ]);
    }

    public function test_paypal_success_rejects_an_order_paid_by_another_user(): void
    {
        $this->configurePayPal();
        $payer = $this->createSeeker();
        $attacker = $this->createSeeker();

        Http::fake([
            self::PAYPAL_API.'/v1/oauth2/token' => Http::response(['access_token' => 'token', 'expires_in' => 3600]),
            self::PAYPAL_API.'/v2/checkout/orders/ORDER-OTHER/capture' => Http::response($this->paypalOrder('ORDER-OTHER', $payer, 'premium', '49.00')),
        ]);

        $this->actingAs($attacker)
            ->get(route('subscription.paypal.success', ['token' => 'ORDER-OTHER']))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('subscriptions', ['payment_id' => 'ORDER-OTHER']);
    }

    public function test_paypal_capture_webhook_after_success_page_does_not_create_a_second_subscription(): void
    {
        $seeker = $this->createSeeker();
        app(SubscriptionService::class)->activateSubscription($seeker, 'premium', 'one_time_marriage', 49.00, 'paypal', 'ORDER-555');

        $this->postJson(route('webhook.paypal'), [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAPTURE-555',
                'custom_id' => json_encode(['user_id' => $seeker->id, 'plan' => 'premium', 'billing_cycle' => 'one_time_marriage', 'promo_code' => '']),
                'amount' => ['currency_code' => 'USD', 'value' => '49.00'],
                'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER-555']],
            ],
        ])->assertOk()->assertJson(['status' => 'already_processed']);

        $this->assertSame(1, Subscription::where('user_id', $seeker->id)->where('payment_method', 'paypal')->count());
    }

    public function test_paypal_order_approved_webhook_does_not_activate_before_capture(): void
    {
        $seeker = $this->createSeeker();

        $this->postJson(route('webhook.paypal'), [
            'event_type' => 'CHECKOUT.ORDER.APPROVED',
            'resource' => [
                'id' => 'ORDER-APPROVED',
                'custom_id' => json_encode(['user_id' => $seeker->id, 'plan' => 'premium', 'billing_cycle' => 'one_time_marriage', 'promo_code' => '']),
                'amount' => ['currency_code' => 'USD', 'value' => '49.00'],
            ],
        ])->assertOk();

        $this->assertFalse($this->hasPaidPlan($seeker));
    }

    /**
     * Run the request as production would see it. CSRF is enforced outside the testing
     * environment, so it is switched off here to reach the payment logic under test.
     */
    private function simulateProduction(): void
    {
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function createSeeker(): User
    {
        return User::factory()->create(['role' => 'seeker', 'is_verified' => true, 'is_active' => true]);
    }

    private function hasPaidPlan(User $user): bool
    {
        return Subscription::where('user_id', $user->id)->where('plan', '!=', 'free')->exists();
    }

    private function configurePayPal(): void
    {
        config([
            'services.paypal.client_id' => 'dummy_paypal_client_id',
            'services.paypal.client_secret' => 'dummy_paypal_client_secret',
            'services.paypal.mode' => 'sandbox',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function paypalOrder(string $orderId, User $user, string $plan, string $amount): array
    {
        return [
            'id' => $orderId,
            'status' => 'COMPLETED',
            'purchase_units' => [[
                'custom_id' => json_encode(['user_id' => $user->id, 'plan' => $plan, 'billing_cycle' => 'one_time_marriage', 'promo_code' => '']),
                'amount' => ['currency_code' => 'USD', 'value' => $amount],
                'payments' => ['captures' => [['id' => 'CAPTURE-'.$orderId, 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => $amount]]]],
            ]],
        ];
    }
}
