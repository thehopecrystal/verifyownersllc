<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\WalletTransaction;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PaymentService;
    }

    private function makeWalletPayment(float $amount = 5000.00): Payment
    {
        $user = User::factory()->create();

        return Payment::create([
            'user_id' => $user->id,
            'reference' => 'VO-WT-SVC-TEST-1',
            'amount' => $amount,
            'currency' => 'NGN',
            'status' => 'pending',
            'gateway' => 'paystack',
            'description' => 'Wallet top-up',
        ]);
    }

    public function test_second_call_does_not_double_credit(): void
    {
        $payment = $this->makeWalletPayment();
        $data = ['id' => 111, 'amount' => 500000]; // kobo

        $this->assertTrue($this->service->handleSuccessfulPayment($payment, $data));

        $fresh = Payment::where('reference', 'VO-WT-SVC-TEST-1')->first();
        $this->assertFalse($this->service->handleSuccessfulPayment($fresh, $data));

        $this->assertSame(5000.0, (float) $payment->user->fresh()->wallet_balance);
        $this->assertSame(1, WalletTransaction::where('reference', 'VO-WT-SVC-TEST-1')->count());
    }

    public function test_rejects_amount_mismatch(): void
    {
        $payment = $this->makeWalletPayment();

        $this->assertFalse($this->service->handleSuccessfulPayment($payment, ['id' => 1, 'amount' => 100]));

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'pending']);
        $this->assertSame(0.0, (float) $payment->user->fresh()->wallet_balance);
    }

    public function test_rejects_missing_amount(): void
    {
        $payment = $this->makeWalletPayment();

        $this->assertFalse($this->service->handleSuccessfulPayment($payment, ['id' => 1]));

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'pending']);
    }

    public function test_activates_subscription_on_success(): void
    {
        $user = User::factory()->create();

        $plan = SubscriptionPlan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 2500,
            'duration_days' => 30,
        ]);

        // The app creates subscriptions as 'active'; the payment extends them.
        $subscription = UserSubscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now(),
        ]);

        $payment = Payment::create([
            'user_id' => $user->id,
            'payable_type' => UserSubscription::class,
            'payable_id' => $subscription->id,
            'reference' => 'VO-SUB-SVC-TEST-1',
            'amount' => 2500,
            'currency' => 'NGN',
            'status' => 'pending',
            'gateway' => 'paystack',
        ]);

        $this->assertTrue($this->service->handleSuccessfulPayment($payment, ['id' => 222, 'amount' => 250000]));

        $subscription->refresh();
        $this->assertSame('active', $subscription->status);
        $this->assertTrue($subscription->ends_at->isFuture());

        // Wallet must NOT be credited for a subscription payment
        $this->assertSame(0.0, (float) $user->fresh()->wallet_balance);
    }

    public function test_resolves_paystack_kobo_amounts(): void
    {
        $this->assertSame(5000.0, $this->service->resolvePaidAmount('paystack', ['amount' => 500000]));
        $this->assertSame(0.01, $this->service->resolvePaidAmount('paystack', ['amount' => 1]));
        $this->assertNull($this->service->resolvePaidAmount('paystack', []));
    }
}
