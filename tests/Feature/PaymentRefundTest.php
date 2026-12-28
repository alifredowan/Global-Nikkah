<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentRefundTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = User::factory()->create(['role' => 'seeker', 'gender' => 'male', 'is_active' => true]);
    }

    private function buy(string $method, string $paymentId, array $details): Subscription
    {
        return app(SubscriptionService::class)->activateSubscription($this->member, 'premium', 'one_time_marriage', 49.0, $method, $paymentId, null, $details);
    }

    private function stripeEvent(string $type, array $object): void
    {
        $this->postJson(route('webhook.stripe'), ['type' => $type, 'data' => ['object' => $object]])->assertOk();
    }

    public function test_a_full_stripe_refund_ends_the_plan_once(): void
    {
        $pass = $this->buy('stripe', 'cs_1', ['id' => 'cs_1', 'payment_intent' => 'pi_1']);

        $this->stripeEvent('charge.refunded', ['payment_intent' => 'pi_1', 'refunded' => false]);
        $this->stripeEvent('charge.refunded', ['payment_intent' => 'pi_other', 'refunded' => true]);
        $this->assertTrue($this->member->fresh()->isPremium());

        $this->stripeEvent('charge.refunded', ['payment_intent' => 'pi_1', 'refunded' => true]);
        $this->stripeEvent('charge.refunded', ['payment_intent' => 'pi_1', 'refunded' => true]);

        $this->assertFalse($this->member->fresh()->isPremium());
        $this->assertSame('refunded', $pass->fresh()->status);
        $this->assertSame(2, $this->member->subscriptions()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'subscription_refunded', 'target_id' => $pass->id]);
    }

    public function test_a_dispute_ends_the_plan_only_when_it_is_lost(): void
    {
        $this->buy('stripe', 'cs_1', ['id' => 'cs_1', 'payment_intent' => 'pi_1']);

        $this->stripeEvent('charge.dispute.closed', ['payment_intent' => 'pi_1', 'status' => 'won']);
        $this->assertTrue($this->member->fresh()->isPremium());

        $this->stripeEvent('charge.dispute.closed', ['payment_intent' => 'pi_1', 'status' => 'lost']);
        $this->assertFalse($this->member->fresh()->isPremium());
    }

    public function test_refunding_an_older_pass_keeps_the_current_one(): void
    {
        $this->buy('stripe', 'cs_1', ['payment_intent' => 'pi_1']);
        $this->buy('stripe', 'cs_2', ['payment_intent' => 'pi_2']);

        $this->stripeEvent('charge.refunded', ['payment_intent' => 'pi_1', 'refunded' => true]);

        $this->assertTrue($this->member->fresh()->isPremium());
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function storedPayPalDetails(): array
    {
        return [
            'saved from the webhook' => [['id' => 'CAP1']],
            'saved from the success page' => [['id' => 'ORDER1', 'purchase_units' => [['payments' => ['captures' => [['id' => 'CAP1']]]]]]],
        ];
    }

    #[DataProvider('storedPayPalDetails')]
    public function test_a_full_paypal_refund_ends_the_plan(array $details): void
    {
        $this->buy('paypal', 'ORDER1', $details);
        $refund = fn (string $total): array => ['event_type' => 'PAYMENT.CAPTURE.REFUNDED', 'resource' => [
            'id' => 'REF1',
            'amount' => ['value' => '9.00'],
            'seller_payable_breakdown' => ['total_refunded_amount' => ['value' => $total]],
            'links' => [['rel' => 'self', 'href' => 'https://api.paypal.com/v2/payments/refunds/REF1'], ['rel' => 'up', 'href' => 'https://api.paypal.com/v2/payments/captures/CAP1']],
        ]];

        $this->postJson(route('webhook.paypal'), $refund('9.00'))->assertOk();
        $this->assertTrue($this->member->fresh()->isPremium());

        $this->postJson(route('webhook.paypal'), $refund('49.00'))->assertOk();
        $this->assertFalse($this->member->fresh()->isPremium());
    }

    public function test_a_paypal_event_without_ids_changes_nothing(): void
    {
        $this->buy('paypal', 'ORDER1', ['id' => 'CAP1']);

        $this->postJson(route('webhook.paypal'), ['event_type' => 'PAYMENT.CAPTURE.REVERSED', 'resource' => ['id' => 'X']])->assertOk();

        $this->assertTrue($this->member->fresh()->isPremium());
    }
}
