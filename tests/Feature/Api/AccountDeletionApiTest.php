<?php

namespace Tests\Feature\Api;

use App\Models\EscrowTransaction;
use App\Models\OwnershipTransferRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;

class AccountDeletionApiTest extends TestCase
{
    use InteractsWithApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_delete_account_requires_password(): void
    {
        $user = $this->verifiedUser();
        $headers = $this->jwtHeaders($user);

        $this->deleteJson('/api/v1/account', [], $headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_delete_account_rejects_wrong_password(): void
    {
        $user = $this->verifiedUser();
        $headers = $this->jwtHeaders($user);

        $this->deleteJson('/api/v1/account', ['password' => 'wrong-password'], $headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->assertNotSoftDeleted($user);
    }

    public function test_user_can_delete_their_account_and_token_is_revoked(): void
    {
        $user = $this->verifiedUser();
        $headers = $this->jwtHeaders($user);

        $this->deleteJson('/api/v1/account', ['password' => self::API_PASSWORD], $headers)
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertSoftDeleted('users', ['id' => $user->id]);

        // The token used for the deletion is blacklisted
        $this->resetAuth();

        $this->getJson('/api/v1/auth/me', $headers)->assertStatus(401);

        // ...and the soft-deleted user can no longer sign in
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => self::API_PASSWORD,
        ])->assertStatus(422);
    }

    public function test_admins_cannot_delete_their_account_via_api(): void
    {
        $admin = $this->adminUser(['role' => 'admin']);
        $headers = $this->jwtHeaders($admin);

        $this->deleteJson('/api/v1/account', ['password' => self::API_PASSWORD], $headers)
            ->assertStatus(403);

        $this->assertNotSoftDeleted('users', ['id' => $admin->id]);
    }

    public function test_deletion_blocked_while_a_transfer_is_open(): void
    {
        $user = $this->verifiedUser();
        $headers = $this->jwtHeaders($user);

        $asset = $this->createAsset($user, ['status' => 'approved']);

        OwnershipTransferRequest::create([
            'asset_id' => $asset->id,
            'current_owner_id' => $user->id,
            'reference' => 'TR-TEST-'.strtoupper(Str::random(8)),
            'new_owner_name' => 'Buyer Person',
            'new_owner_email' => 'buyer@example.test',
            'new_owner_phone' => '08000000000',
            'transfer_type' => 'sale',
            'status' => 'pending_confirmation',
            'confirmation_token' => hash_hmac('sha256', Str::random(40), config('app.key')),
        ]);

        $this->deleteJson('/api/v1/account', ['password' => self::API_PASSWORD], $headers)
            ->assertStatus(409);

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_deletion_blocked_while_escrow_is_funded(): void
    {
        $user = $this->verifiedUser();
        $buyer = $this->verifiedUser(['email' => 'buyer-funded@example.test']);
        $headers = $this->jwtHeaders($user);

        $asset = $this->createAsset($user, ['status' => 'approved']);

        $transfer = OwnershipTransferRequest::create([
            'asset_id' => $asset->id,
            'current_owner_id' => $user->id,
            'reference' => 'TR-TEST-'.strtoupper(Str::random(8)),
            'new_owner_name' => 'Buyer Person',
            'new_owner_email' => $buyer->email,
            'new_owner_phone' => '08000000000',
            'transfer_type' => 'sale',
            'status' => 'completed',
            'confirmation_token' => null,
        ]);

        EscrowTransaction::create([
            'transfer_request_id' => $transfer->id,
            'payer_id' => $buyer->id,
            'payee_id' => $user->id,
            'amount' => 150000,
            'currency' => 'NGN',
            'status' => 'funded',
        ]);

        $this->deleteJson('/api/v1/account', ['password' => self::API_PASSWORD], $headers)
            ->assertStatus(409);

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_deletion_allowed_when_transfer_completed_and_escrow_released(): void
    {
        $user = $this->verifiedUser();
        $buyer = $this->verifiedUser(['email' => 'buyer-done@example.test']);
        $headers = $this->jwtHeaders($user);

        $asset = $this->createAsset($user, ['status' => 'approved']);

        $transfer = OwnershipTransferRequest::create([
            'asset_id' => $asset->id,
            'current_owner_id' => $user->id,
            'reference' => 'TR-TEST-'.strtoupper(Str::random(8)),
            'new_owner_name' => 'Buyer Person',
            'new_owner_email' => $buyer->email,
            'new_owner_phone' => '08000000000',
            'transfer_type' => 'sale',
            'status' => 'completed',
            'confirmation_token' => null,
        ]);

        EscrowTransaction::create([
            'transfer_request_id' => $transfer->id,
            'payer_id' => $buyer->id,
            'payee_id' => $user->id,
            'amount' => 150000,
            'currency' => 'NGN',
            'status' => 'released',
        ]);

        $this->deleteJson('/api/v1/account', ['password' => self::API_PASSWORD], $headers)
            ->assertOk();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }
}
