<?php

namespace Tests\Feature\Api;

use App\Models\Payment;
use App\Models\Setting;
use App\Models\WalletTransaction;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;

class WalletApiTest extends TestCase
{
    use InteractsWithApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_wallet_returns_balance_and_transactions(): void
    {
        $user = $this->verifiedUser();
        $user->forceFill(['wallet_balance' => 1250.50])->save();

        WalletTransaction::create([
            'user_id' => $user->id, 'type' => 'credit', 'amount' => 2000,
            'balance_after' => 2000, 'description' => 'Top-up', 'reference' => 'WAL-001',
            'transactionable_type' => Payment::class, 'transactionable_id' => 1,
        ]);
        WalletTransaction::create([
            'user_id' => $user->id, 'type' => 'debit', 'amount' => 749.50,
            'balance_after' => 1250.50, 'description' => 'Certificate access', 'reference' => 'WAL-002',
            'transactionable_type' => Payment::class, 'transactionable_id' => 2,
        ]);

        $this->withHeaders($this->jwtHeaders($user))
            ->getJson('/api/v1/wallet')
            ->assertOk()
            ->assertJsonPath('balance', 1250.5)
            ->assertJsonPath('currency', 'NGN')
            ->assertJsonCount(2, 'transactions.data')
            ->assertJsonPath('transactions.pagination.total', 2)
            ->assertJsonPath('transactions.data.0.reference', 'WAL-002'); // latest first
    }

    public function test_wallet_caps_per_page_at_100(): void
    {
        $user = $this->verifiedUser();

        for ($i = 1; $i <= 3; $i++) {
            WalletTransaction::create([
                'user_id' => $user->id, 'type' => 'credit', 'amount' => 100,
                'balance_after' => 100 * $i, 'description' => "Tx {$i}", 'reference' => "REF-{$i}",
                'transactionable_type' => Payment::class, 'transactionable_id' => $i,
            ]);
        }

        $this->withHeaders($this->jwtHeaders($user))
            ->getJson('/api/v1/wallet?per_page=500')
            ->assertOk()
            ->assertJsonPath('transactions.pagination.per_page', 100);
    }

    public function test_topup_validates_amount(): void
    {
        $user = $this->verifiedUser();
        $headers = $this->jwtHeaders($user);

        $this->withHeaders($headers)->postJson('/api/v1/wallet/topup', [])
            ->assertStatus(422)->assertJsonValidationErrors(['amount']);

        $this->withHeaders($headers)->postJson('/api/v1/wallet/topup', ['amount' => 50])
            ->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_topup_initializes_paystack_payment(): void
    {
        $user = $this->verifiedUser();

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'message' => 'Authorization URL created',
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/abc123',
                    'access_code' => 'ACCESS_123',
                    'reference' => 'PSK_REF',
                ],
            ], 200),
        ]);

        $response = $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/wallet/topup', ['amount' => 5000])
            ->assertOk()
            ->assertJsonPath('authorization_url', 'https://checkout.paystack.com/abc123')
            ->assertJsonPath('access_code', 'ACCESS_123');

        $this->assertEquals(5000.0, $response->json('amount'));

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'amount' => 5000,
            'status' => 'pending',
            'gateway' => 'paystack',
        ]);
    }

    public function test_topup_does_not_create_payment_when_gateway_fails(): void
    {
        $user = $this->verifiedUser();

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => false, 'message' => 'Gateway error',
            ], 500),
        ]);

        $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/wallet/topup', ['amount' => 5000])
            ->assertStatus(502);

        $this->assertDatabaseMissing('payments', ['user_id' => $user->id]);
    }

    public function test_bank_transfer_details_availability(): void
    {
        $user = $this->verifiedUser();
        $headers = $this->jwtHeaders($user);

        Setting::set('bank_transfer_enabled', false);

        $this->withHeaders($headers)
            ->getJson('/api/v1/wallet/bank-transfer')
            ->assertStatus(503);

        Setting::set('bank_transfer_enabled', true);

        $this->withHeaders($headers)
            ->getJson('/api/v1/wallet/bank-transfer')
            ->assertOk()
            ->assertJsonPath('account_name', 'VerifyOwners LLC')
            ->assertJsonStructure(['bank_name', 'account_number', 'instructions']);
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/v1/wallet')->assertStatus(401);
    }
}
