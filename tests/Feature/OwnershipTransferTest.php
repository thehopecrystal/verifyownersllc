<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\OwnershipTransferRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OwnershipTransferTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $newOwner;

    private Asset $asset;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['email' => 'owner@example.com']);
        $this->newOwner = User::factory()->create(['email' => 'buyer@example.com']);

        $this->asset = Asset::create([
            'user_id' => $this->owner->id,
            'asset_number' => 'VO-LND-TEST0001',
            'asset_type' => 'land',
            'title' => 'Test Plot, Lekki',
            'status' => 'approved',
        ]);

        $this->token = Str::random(64);
    }

    private function makeTransfer(array $overrides = []): OwnershipTransferRequest
    {
        return OwnershipTransferRequest::create(array_merge([
            'asset_id' => $this->asset->id,
            'current_owner_id' => $this->owner->id,
            'reference' => 'TR-TEST-'.strtoupper(Str::random(6)),
            'new_owner_name' => 'Buyer Person',
            'new_owner_email' => 'buyer@example.com',
            'new_owner_phone' => '08000000000',
            'transfer_type' => 'sale',
            'status' => 'pending_confirmation',
            'confirmation_token' => $this->token,
        ], $overrides));
    }

    public function test_confirm_page_renders_for_valid_token(): void
    {
        $this->makeTransfer();

        $this->get("/transfer/confirm/{$this->token}")
            ->assertOk()
            ->assertSee('Test Plot, Lekki');
    }

    public function test_confirm_page_404_for_expired_token(): void
    {
        $transfer = $this->makeTransfer();
        $transfer->created_at = now()->subHours(73); // tokens expire after 72h
        $transfer->save();

        $this->get("/transfer/confirm/{$this->token}")->assertNotFound();
    }

    public function test_confirm_requires_authentication(): void
    {
        $this->makeTransfer();

        $this->post("/transfer/confirm/{$this->token}")
            ->assertRedirect(route('login'));
    }

    public function test_confirm_by_wrong_email_is_forbidden(): void
    {
        $this->makeTransfer();

        $stranger = User::factory()->create(['email' => 'stranger@example.com']);

        $this->actingAs($stranger)
            ->post("/transfer/confirm/{$this->token}")
            ->assertForbidden();
    }

    public function test_confirm_marks_transfer_and_token_is_single_use(): void
    {
        $transfer = $this->makeTransfer();

        $this->actingAs($this->newOwner)
            ->post("/transfer/confirm/{$this->token}")
            ->assertRedirect();

        $transfer->refresh();

        $this->assertSame('new_owner_confirmed', $transfer->status);
        $this->assertSame($this->newOwner->id, (int) $transfer->new_owner_id);
        $this->assertNotNull($transfer->new_owner_confirmed_at);
        $this->assertNull($transfer->confirmation_token);

        // The same token can never be used again
        $this->post("/transfer/confirm/{$this->token}")->assertNotFound();
    }
}
