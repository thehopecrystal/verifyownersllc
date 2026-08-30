<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\ProcessedWebhook;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaystackWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_webhook_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.paystack.secret' => self::SECRET,
            'payments.webhook.verify_ip' => true,
            'payments.webhook.allowed_ips' => ['127.0.0.1'], // test client IP
        ]);
    }

    private function makePayment(string $reference = 'VO-WT-TESTABC123', float $amount = 5000.00): Payment
    {
        $user = User::factory()->create();

        return Payment::create([
            'user_id' => $user->id,
            'reference' => $reference,
            'amount' => $amount,
            'currency' => 'NGN',
            'status' => 'pending',
            'gateway' => 'paystack',
            'description' => 'Wallet top-up',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'event' => 'charge.success',
            'data' => array_merge([
                'id' => 987654321,
                'reference' => 'VO-WT-TESTABC123',
                'amount' => 500000, // kobo => NGN 5,000.00
                'currency' => 'NGN',
                'channel' => 'card',
            ], $overrides),
        ], $overrides);
    }

    private function postWebhook(array $payload, ?string $signature = null): TestResponse
    {
        return $this->postJson('/paystack/webhook', $payload, [
            'x-paystack-signature' => $signature ?? hash_hmac('sha512', json_encode($payload), self::SECRET),
        ]);
    }

    public function test_rejects_invalid_signature(): void
    {
        $this->makePayment();

        $this->postWebhook($this->payload(), 'invalid-signature')
            ->assertStatus(400);

        $this->assertDatabaseHas('payments', ['reference' => 'VO-WT-TESTABC123', 'status' => 'pending']);
    }

    public function test_rejects_webhook_from_unauthorized_ip(): void
    {
        config(['payments.webhook.allowed_ips' => ['52.31.139.75']]); // not the test client IP

        $this->makePayment();

        $this->postWebhook($this->payload())
            ->assertStatus(403);

        $this->assertDatabaseHas('payments', ['reference' => 'VO-WT-TESTABC123', 'status' => 'pending']);
    }

    public function test_ip_check_can_be_disabled(): void
    {
        config(['payments.webhook.verify_ip' => false, 'payments.webhook.allowed_ips' => []]);

        $this->makePayment();

        $this->postWebhook($this->payload())->assertOk();

        $this->assertDatabaseHas('payments', ['reference' => 'VO-WT-TESTABC123', 'status' => 'success']);
    }

    public function test_valid_charge_success_credits_wallet(): void
    {
        $payment = $this->makePayment();

        $this->postWebhook($this->payload())->assertOk();

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'success']);

        $balance = (float) $payment->user->fresh()->wallet_balance;
        $this->assertSame(5000.0, $balance);

        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $payment->user_id,
            'type' => 'credit',
            'amount' => '5000.00',
            'balance_after' => '5000.00',
            'reference' => 'VO-WT-TESTABC123',
        ]);

        $this->assertDatabaseHas('processed_webhooks', [
            'gateway' => 'paystack',
            'event_id' => '987654321',
        ]);
    }

    public function test_duplicate_event_is_ignored(): void
    {
        $payment = $this->makePayment();

        $this->postWebhook($this->payload())->assertOk();
        $this->postWebhook($this->payload())->assertOk(); // replay

        $this->assertSame(5000.0, (float) $payment->user->fresh()->wallet_balance);
        $this->assertSame(1, WalletTransaction::where('reference', 'VO-WT-TESTABC123')->count());
        $this->assertSame(1, ProcessedWebhook::where('event_id', '987654321')->count());
    }

    public function test_amount_mismatch_is_rejected(): void
    {
        $payment = $this->makePayment();

        // Gateway reports NGN 999,000.00 while the payment record is NGN 5,000.00
        $this->postWebhook($this->payload(['amount' => 99900000]))->assertOk();

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'pending']);
        $this->assertSame(0.0, (float) $payment->user->fresh()->wallet_balance);
    }

    public function test_missing_amount_is_rejected(): void
    {
        $payment = $this->makePayment();

        $payload = $this->payload();
        unset($payload['data']['amount']);

        $this->postWebhook($payload)->assertOk();

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'pending']);
        $this->assertSame(0.0, (float) $payment->user->fresh()->wallet_balance);
    }

    public function test_charge_failed_marks_payment_failed(): void
    {
        $payment = $this->makePayment();

        $this->postWebhook($this->payload(['event' => 'charge.failed']))
            ->assertOk();

        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'failed']);
        $this->assertSame(0.0, (float) $payment->user->fresh()->wallet_balance);
    }
}
