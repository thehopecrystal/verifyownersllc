<?php

namespace Tests\Feature\Api;

use App\Models\CertificateAccess;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;

class CertificateApiTest extends TestCase
{
    use InteractsWithApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Setting::set('certificate_search_fee', 500);
    }

    // ── Public verification ───────────────────────────────────────────────

    public function test_public_verify_returns_certificate(): void
    {
        $owner = $this->kycUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset);

        $this->getJson("/api/v1/verify/{$cert->certificate_number}")
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('certificate_number', $cert->certificate_number)
            ->assertJsonPath('owner_name', $owner->name)
            ->assertJsonPath('asset.number', $asset->asset_number);
    }

    public function test_public_verify_marks_revoked_certificates_invalid(): void
    {
        $owner = $this->kycUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset, ['is_revoked' => true]);

        $this->getJson("/api/v1/verify/{$cert->certificate_number}")
            ->assertOk()
            ->assertJsonPath('valid', false)
            ->assertJsonPath('is_revoked', true);
    }

    public function test_public_verify_404_for_unknown_numbers(): void
    {
        $this->getJson('/api/v1/verify/VC-UNKNOWN-0001')
            ->assertStatus(404)
            ->assertJsonPath('valid', false);
    }

    // ── Search (premium) ──────────────────────────────────────────────────

    public function test_search_requires_a_subscription(): void
    {
        $user = $this->kycUser(); // verified but no subscription

        $this->withHeaders($this->jwtHeaders($user))
            ->getJson('/api/v1/certificates/search?q=title')
            ->assertStatus(402);
    }

    public function test_search_finds_certificates_and_rejects_short_queries(): void
    {
        $owner = $this->premiumUser();
        $asset = $this->createAsset($owner, ['title' => 'Lekki Duplex', 'status' => 'approved']);
        $cert = $this->createCertificate($asset);

        $headers = $this->jwtHeaders($owner);

        $this->withHeaders($headers)->getJson('/api/v1/certificates/search?q=le')
            ->assertStatus(422);

        $this->withHeaders($headers)->getJson('/api/v1/certificates/search?q=Lekki')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.certificate_number', $cert->certificate_number)
            ->assertJsonPath('data.0.user_has_access', true)
            ->assertJsonStructure(['search_fee', 'data']);
    }

    public function test_search_excludes_revoked_certificates(): void
    {
        $owner = $this->premiumUser();
        $asset = $this->createAsset($owner, ['title' => 'Ikeja Shop', 'status' => 'approved']);
        $this->createCertificate($asset, ['is_revoked' => true]);

        $this->withHeaders($this->jwtHeaders($owner))
            ->getJson('/api/v1/certificates/search?q=Ikeja')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    // ── Viewing ───────────────────────────────────────────────────────────

    public function test_owner_can_view_certificate_and_scan_count_increments(): void
    {
        $owner = $this->premiumUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset);

        $this->withHeaders($this->jwtHeaders($owner))
            ->getJson("/api/v1/certificates/{$cert->id}")
            ->assertOk()
            ->assertJsonPath('data.access_type', 'owner')
            ->assertJsonPath('data.certificate_number', $cert->certificate_number);

        $this->assertSame(1, $cert->fresh()->scan_count);
    }

    public function test_non_owner_without_access_gets_402(): void
    {
        $owner = $this->premiumUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset);
        $buyer = $this->premiumUser();

        $this->withHeaders($this->jwtHeaders($buyer))
            ->getJson("/api/v1/certificates/{$cert->id}")
            ->assertStatus(402)
            ->assertJsonPath('message', 'Purchase access to view this certificate.');

        $this->assertSame(0, $cert->fresh()->scan_count);
    }

    public function test_purchased_access_allows_viewing(): void
    {
        $owner = $this->premiumUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset);
        $buyer = $this->premiumUser();
        $buyer->forceFill(['wallet_balance' => 2000])->save();

        $this->withHeaders($this->jwtHeaders($buyer))
            ->postJson("/api/v1/certificates/{$cert->id}/access/purchase")
            ->assertOk();

        $response = $this->withHeaders($this->jwtHeaders($buyer))
            ->getJson("/api/v1/certificates/{$cert->id}")
            ->assertOk()
            ->assertJsonPath('data.access_type', 'purchased');

        $this->assertNotNull($response->json('data.access_expires_at'));
    }

    // ── Purchase ──────────────────────────────────────────────────────────

    public function test_purchase_deducts_wallet_and_grants_30_day_access(): void
    {
        $owner = $this->premiumUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset);
        $buyer = $this->premiumUser();
        $buyer->forceFill(['wallet_balance' => 1000])->save();

        $response = $this->withHeaders($this->jwtHeaders($buyer))
            ->postJson("/api/v1/certificates/{$cert->id}/access/purchase")
            ->assertOk();

        $this->assertEquals(500.0, $response->json('data.wallet_balance'));

        $access = CertificateAccess::where('user_id', $buyer->id)
            ->where('certificate_id', $cert->id)->first();

        $this->assertNotNull($access);
        $this->assertSame('paid', $access->status);
        $this->assertSame(500.0, (float) $access->fee_paid);
        $this->assertTrue($access->expires_at->isFuture());

        $this->assertSame(500.0, (float) $buyer->fresh()->wallet_balance);

        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $buyer->id, 'type' => 'debit', 'amount' => 500,
        ]);
        $this->assertDatabaseHas('payments', [
            'user_id' => $buyer->id, 'gateway' => 'wallet', 'status' => 'success',
        ]);
    }

    public function test_purchase_requires_sufficient_wallet_balance(): void
    {
        $owner = $this->premiumUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset);
        $buyer = $this->premiumUser(); // zero balance

        $response = $this->withHeaders($this->jwtHeaders($buyer))
            ->postJson("/api/v1/certificates/{$cert->id}/access/purchase")
            ->assertStatus(402);

        $this->assertEquals(500.0, $response->json('required'));

        $this->assertDatabaseMissing('certificate_accesses', ['user_id' => $buyer->id]);
        $this->assertSame(0.0, (float) $buyer->fresh()->wallet_balance);
    }

    public function test_owner_gets_permanent_access_for_free(): void
    {
        $owner = $this->premiumUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset);

        $response = $this->withHeaders($this->jwtHeaders($owner))
            ->postJson("/api/v1/certificates/{$cert->id}/access/purchase")
            ->assertOk();

        $this->assertEquals(0.0, $response->json('data.fee_paid'));

        $access = CertificateAccess::where('user_id', $owner->id)->first();

        $this->assertNotNull($access);
        $this->assertNull($access->expires_at); // permanent
        $this->assertNull($access->payment_id); // never charged
        $this->assertSame(0.0, (float) $owner->fresh()->wallet_balance);
    }

    public function test_repeat_purchase_is_rejected(): void
    {
        $owner = $this->premiumUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset);
        $buyer = $this->premiumUser();
        $buyer->forceFill(['wallet_balance' => 1000])->save();

        $headers = $this->jwtHeaders($buyer);

        $this->withHeaders($headers)
            ->postJson("/api/v1/certificates/{$cert->id}/access/purchase")->assertOk();

        $this->withHeaders($headers)
            ->postJson("/api/v1/certificates/{$cert->id}/access/purchase")
            ->assertStatus(409);

        $this->assertSame(500.0, (float) $buyer->fresh()->wallet_balance); // charged once
    }

    // ── My access ─────────────────────────────────────────────────────────

    public function test_my_access_lists_paid_certificates(): void
    {
        $owner = $this->premiumUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset);
        $buyer = $this->premiumUser();

        CertificateAccess::create([
            'user_id' => $buyer->id,
            'certificate_id' => $cert->id,
            'asset_id' => $asset->id,
            'fee_paid' => 500,
            'status' => 'paid',
            'expires_at' => now()->addDays(30),
        ]);

        $this->withHeaders($this->jwtHeaders($buyer))
            ->getJson('/api/v1/certificates/my-access')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.certificate_number', $cert->certificate_number)
            ->assertJsonPath('pagination.total', 1);
    }
}
