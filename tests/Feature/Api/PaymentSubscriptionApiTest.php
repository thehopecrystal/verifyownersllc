<?php

namespace Tests\Feature\Api;

use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;

class PaymentSubscriptionApiTest extends TestCase
{
    use InteractsWithApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function paidPlan(): SubscriptionPlan
    {
        return SubscriptionPlan::where('is_active', true)
            ->where('price', '>', 0)
            ->orderBy('price')
            ->firstOr(fn () => SubscriptionPlan::firstOrFail());
    }

    private function fakeInitialize(): void
    {
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'message' => 'Authorization URL created',
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/sub1',
                    'access_code' => 'ACCESS_SUB_1',
                    'reference' => 'PSK_SUB_REF',
                ],
            ], 200),
        ]);
    }

    // ── Payments ──────────────────────────────────────────────────────────

    public function test_payments_list_only_own_and_support_filters(): void
    {
        $user = $this->verifiedUser();
        $other = $this->verifiedUser();

        Payment::create([
            'user_id' => $user->id, 'reference' => 'PAY-MINE-1', 'amount' => 1000,
            'currency' => 'NGN', 'status' => 'success', 'gateway' => 'paystack',
            'description' => 'Top-up',
        ]);
        Payment::create([
            'user_id' => $other->id, 'reference' => 'PAY-OTHER-1', 'amount' => 500,
            'currency' => 'NGN', 'status' => 'pending', 'gateway' => 'paystack',
            'description' => 'Top-up',
        ]);
        Payment::create([
            'user_id' => $user->id, 'reference' => 'PAY-MINE-2', 'amount' => 300,
            'currency' => 'NGN', 'status' => 'pending', 'gateway' => 'paystack',
            'description' => 'Subscription',
        ]);

        $headers = $this->jwtHeaders($user);

        $this->withHeaders($headers)->getJson('/api/v1/payments')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('pagination.total', 2);

        $this->withHeaders($headers)->getJson('/api/v1/payments?status=success')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference', 'PAY-MINE-1');

        $this->withHeaders($headers)->getJson('/api/v1/payments?status=bogus')
            ->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_show_payment_allows_only_the_owner(): void
    {
        $user = $this->verifiedUser();
        $other = $this->verifiedUser();

        $mine = Payment::create([
            'user_id' => $user->id, 'reference' => 'PAY-SHOW-1', 'amount' => 700,
            'currency' => 'NGN', 'status' => 'pending', 'gateway' => 'paystack',
            'description' => 'Top-up',
        ]);
        $theirs = Payment::create([
            'user_id' => $other->id, 'reference' => 'PAY-SHOW-2', 'amount' => 700,
            'currency' => 'NGN', 'status' => 'pending', 'gateway' => 'paystack',
            'description' => 'Top-up',
        ]);

        $response = $this->withHeaders($this->jwtHeaders($user))
            ->getJson("/api/v1/payments/{$mine->id}")
            ->assertOk()
            ->assertJsonPath('reference', 'PAY-SHOW-1');

        $this->assertEquals(700.0, $response->json('amount'));

        $this->withHeaders($this->jwtHeaders($user))
            ->getJson("/api/v1/payments/{$theirs->id}")
            ->assertStatus(403);
    }

    public function test_verify_rejects_unknown_references_and_non_paystack_gateways(): void
    {
        $user = $this->verifiedUser();
        $headers = $this->jwtHeaders($user);

        $this->withHeaders($headers)
            ->getJson('/api/v1/payments/verify/UNKNOWN-REF')
            ->assertStatus(404);

        Payment::create([
            'user_id' => $user->id, 'reference' => 'WAL-VERIFY-1', 'amount' => 100,
            'currency' => 'NGN', 'status' => 'pending', 'gateway' => 'wallet',
            'description' => 'Certificate access',
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/v1/payments/verify/WAL-VERIFY-1')
            ->assertStatus(400)
            ->assertJsonPath('verified', false);
    }

    public function test_verify_confirms_paystack_payment_and_credits_wallet(): void
    {
        $user = $this->verifiedUser();

        $payment = Payment::create([
            'user_id' => $user->id, 'reference' => 'WTP-VERIFY-1', 'amount' => 2500,
            'currency' => 'NGN', 'status' => 'pending', 'gateway' => 'paystack',
            'description' => 'API Wallet top-up',
        ]);

        Http::fake([
            'api.paystack.co/transaction/verify/WTP-VERIFY-1' => Http::response([
                'status' => true,
                'message' => 'Verification successful',
                'data' => [
                    'status' => 'success',
                    'reference' => 'WTP-VERIFY-1',
                    'amount' => 250000, // kobo
                    'currency' => 'NGN',
                ],
            ], 200),
        ]);

        $this->withHeaders($this->jwtHeaders($user))
            ->getJson('/api/v1/payments/verify/WTP-VERIFY-1')
            ->assertOk()
            ->assertJsonPath('verified', true)
            ->assertJsonPath('status', 'success');

        $this->assertSame('success', $payment->fresh()->status);

        // A top-up payment has no payable model — the service credits the wallet
        $this->assertSame(2500.0, (float) $user->fresh()->wallet_balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $user->id, 'type' => 'credit', 'reference' => 'WTP-VERIFY-1',
        ]);
    }

    // ── Plans & subscription ──────────────────────────────────────────────

    public function test_plans_are_public(): void
    {
        $this->getJson('/api/v1/plans')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'price', 'duration_days']]]);
    }

    public function test_current_subscription_after_registration(): void
    {
        $payload = [
            'name' => 'Sub Tester',
            'username' => 'subtester',
            'email' => 'subtester@example.test',
            'phone' => '08011122233',
            'password' => self::API_PASSWORD,
            'password_confirmation' => self::API_PASSWORD,
            'terms' => '1',
        ];

        $this->postJson('/api/v1/auth/register', $payload)->assertCreated();

        $user = User::where('email', 'subtester@example.test')->firstOrFail();
        $headers = $this->jwtHeaders($user);

        $this->withHeaders($headers)->getJson('/api/v1/subscription')
            ->assertOk()
            ->assertJsonPath('subscribed', true)
            ->assertJsonPath('data.status', 'active');
    }

    public function test_subscribe_creates_pending_subscription_and_initializes_payment(): void
    {
        $user = $this->verifiedUser(); // factory user — no subscription rows
        $plan = $this->paidPlan();

        $this->fakeInitialize();

        $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/subscription', ['plan_id' => $plan->id])
            ->assertOk()
            ->assertJsonPath('authorization_url', 'https://checkout.paystack.com/sub1')
            ->assertJsonPath('plan', $plan->name);

        $subscription = UserSubscription::where('user_id', $user->id)
            ->latest('id')->first();

        $this->assertNotNull($subscription);
        // Unpaid subscriptions stay pending — the gate ignores them
        $this->assertSame('pending', $subscription->status);

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'status' => 'pending',
            'payable_id' => $subscription->id,
        ]);
    }

    public function test_subscribe_rejects_users_with_active_subscription(): void
    {
        $user = $this->premiumUser(); // already has an active subscription
        $plan = $this->paidPlan();

        $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/subscription', ['plan_id' => $plan->id])
            ->assertStatus(409);
    }

    public function test_expired_subscription_does_not_block_a_new_purchase(): void
    {
        $user = $this->kycUser();
        $plan = $this->paidPlan();

        // A stale row still marked 'active' but past its ends_at
        UserSubscription::forceCreate([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now()->subDays(60),
            'ends_at' => now()->subDay(),
        ]);

        $this->fakeInitialize();

        $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/subscription', ['plan_id' => $plan->id])
            ->assertOk(); // must NOT be a 409
    }

    public function test_subscribe_cleans_up_rows_when_gateway_fails(): void
    {
        $user = $this->verifiedUser();
        $plan = $this->paidPlan();

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => false, 'message' => 'Gateway error',
            ], 500),
        ]);

        $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/subscription', ['plan_id' => $plan->id])
            ->assertStatus(502);

        $this->assertDatabaseMissing('user_subscriptions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('payments', ['user_id' => $user->id]);
    }

    public function test_subscribe_validates_plan(): void
    {
        $user = $this->verifiedUser();
        $headers = $this->jwtHeaders($user);

        $this->withHeaders($headers)->postJson('/api/v1/subscription', [])
            ->assertStatus(422)->assertJsonValidationErrors(['plan_id']);

        $this->withHeaders($headers)->postJson('/api/v1/subscription', ['plan_id' => 999999])
            ->assertStatus(422)->assertJsonValidationErrors(['plan_id']);
    }
}
