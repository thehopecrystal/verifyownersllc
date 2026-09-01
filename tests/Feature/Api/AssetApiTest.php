<?php

namespace Tests\Feature\Api;

use App\Models\Asset;
use App\Models\Electronics;
use App\Models\StolenReport;
use App\Models\Vehicle;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;

class AssetApiTest extends TestCase
{
    use InteractsWithApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    // ── Listing ───────────────────────────────────────────────────────────

    public function test_index_lists_only_the_users_assets(): void
    {
        $user = $this->kycUser();
        $other = $this->kycUser();

        $mine = $this->createAsset($user, ['title' => 'Mine']);
        $this->createAsset($other, ['title' => 'Theirs']);

        $this->withHeaders($this->jwtHeaders($user))
            ->getJson('/api/v1/assets')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.title', 'Mine')
            ->assertJsonPath('pagination.total', 1);
    }

    public function test_index_filters_by_status_and_type_and_rejects_unknown_values(): void
    {
        $user = $this->kycUser();

        $this->createAsset($user, ['status' => 'draft']);
        $this->createAsset($user, [
            'status' => 'approved', 'asset_type' => 'vehicle',
            'asset_number' => Asset::generateAssetNumber('vehicle'),
        ]);

        $headers = $this->jwtHeaders($user);

        $this->withHeaders($headers)->getJson('/api/v1/assets?status=approved')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->withHeaders($headers)->getJson('/api/v1/assets?type=vehicle')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->withHeaders($headers)->getJson('/api/v1/assets?type=bananas')
            ->assertStatus(422)->assertJsonValidationErrors(['type']);

        $this->withHeaders($headers)->getJson('/api/v1/assets?status=nope')
            ->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_show_returns_detailed_asset_for_owner(): void
    {
        $user = $this->kycUser();
        $asset = $this->createAsset($user, ['title' => 'My Plot']);

        $this->withHeaders($this->jwtHeaders($user))
            ->getJson("/api/v1/assets/{$asset->asset_number}")
            ->assertOk()
            ->assertJsonPath('title', 'My Plot')
            ->assertJsonPath('asset_number', $asset->asset_number)
            ->assertJsonPath('state', 'Lagos');
    }

    public function test_show_forbids_non_owners(): void
    {
        $owner = $this->kycUser();
        $asset = $this->createAsset($owner);
        $other = $this->kycUser();

        $this->withHeaders($this->jwtHeaders($other))
            ->getJson("/api/v1/assets/{$asset->asset_number}")
            ->assertStatus(403);
    }

    // ── Public verification ───────────────────────────────────────────────

    public function test_public_verify_returns_approved_asset(): void
    {
        $owner = $this->kycUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);
        $cert = $this->createCertificate($asset);

        $this->getJson("/api/v1/assets/verify/{$asset->asset_number}")
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('asset_number', $asset->asset_number)
            ->assertJsonPath('owner_name', $owner->name)
            ->assertJsonPath('certificate.certificate_number', $cert->certificate_number);
    }

    public function test_public_verify_404_for_unknown_or_unapproved_assets(): void
    {
        $user = $this->kycUser();

        $this->getJson('/api/v1/assets/verify/VO-DOES-NOT-EXIST')
            ->assertStatus(404)->assertJsonPath('valid', false);

        $draft = $this->createAsset($user); // drafts are not publicly verifiable

        $this->getJson("/api/v1/assets/verify/{$draft->asset_number}")
            ->assertStatus(404)->assertJsonPath('valid', false);
    }

    // ── Access control ────────────────────────────────────────────────────

    public function test_kyc_gate_blocks_unverified_users(): void
    {
        $user = $this->verifiedUser(); // email verified, KYC pending

        $this->withHeaders($this->jwtHeaders($user))
            ->getJson('/api/v1/assets')
            ->assertStatus(403)
            ->assertJsonPath('code', 'kyc_required');
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/v1/assets')->assertStatus(401);
    }

    // ── Registration ──────────────────────────────────────────────────────

    public function test_store_land_creates_asset_with_details(): void
    {
        $user = $this->kycUser();

        $response = $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/assets/land', [
                'title' => 'Plot 12, Lekki',
                'description' => 'Fenced plot',
                'state' => 'Lagos',
                'lga' => 'Eti-Osa',
                'location_address' => 'Lekki Phase 1',
                'land_use_type' => 'residential',
                'plot_number' => 'BLK-5-PLOT-12',
                'size_sqm' => 650,
            ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Land property registered successfully.')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.land.plot_number', 'BLK-5-PLOT-12');

        $asset = Asset::where('user_id', $user->id)->first();

        $this->assertNotNull($asset);
        $this->assertSame('land', $asset->asset_type);
        $this->assertDatabaseHas('land_properties', [
            'asset_id' => $asset->id, 'land_use_type' => 'residential',
        ]);
    }

    public function test_store_land_validates_required_fields(): void
    {
        $user = $this->kycUser();

        $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/assets/land', ['title' => 'Plot'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['state', 'location_address', 'land_use_type']);
    }

    public function test_store_vehicle_creates_asset(): void
    {
        $user = $this->kycUser();

        $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/assets/vehicle', [
                'title' => 'My Corolla',
                'make' => 'Toyota',
                'model' => 'Corolla',
                'year' => 2020,
                'color' => 'Silver',
                'vehicle_type' => 'car',
                'plate_number' => 'KJA123AB',
                'state' => 'Lagos',
            ])
            ->assertCreated()
            ->assertJsonPath('data.vehicle.make', 'Toyota');

        $this->assertDatabaseHas('vehicles', ['plate_number' => 'KJA123AB']);
    }

    public function test_store_vehicle_rejects_future_years_and_duplicate_plates(): void
    {
        $user = $this->kycUser();
        $headers = $this->jwtHeaders($user);

        $payload = [
            'title' => 'X', 'make' => 'Toyota', 'model' => 'Corolla',
            'year' => date('Y') + 5, 'color' => 'Red', 'vehicle_type' => 'car',
            'state' => 'Lagos',
        ];

        $this->withHeaders($headers)->postJson('/api/v1/assets/vehicle', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['year']);

        $valid = array_merge($payload, ['year' => 2020, 'plate_number' => 'DUP123AA']);

        $this->withHeaders($headers)->postJson('/api/v1/assets/vehicle', $valid)->assertCreated();

        $this->withHeaders($headers)
            ->postJson('/api/v1/assets/vehicle', array_merge($valid, ['year' => 2021]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['plate_number']);
    }

    public function test_store_electronics_creates_asset(): void
    {
        $user = $this->kycUser();

        $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/assets/electronics', [
                'title' => 'iPhone 15',
                'device_type' => 'smartphone',
                'brand' => 'Apple',
                'model' => 'iPhone 15',
                'serial_number' => 'F2LX9ABCDEF',
            ])
            ->assertCreated()
            ->assertJsonPath('data.electronics.brand', 'Apple');

        // Unknown device types are a validation error, not a 500 from the
        // database enum
        $this->withHeaders($this->jwtHeaders($user))
            ->postJson('/api/v1/assets/electronics', [
                'title' => 'Fridge', 'device_type' => 'hyperdrive',
                'brand' => 'LG', 'model' => 'GC-B247',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['device_type']);
    }

    // ── Verification workflow ─────────────────────────────────────────────

    public function test_submit_for_verification_moves_draft_to_pending(): void
    {
        $user = $this->kycUser();
        $asset = $this->createAsset($user);

        $this->withHeaders($this->jwtHeaders($user))
            ->postJson("/api/v1/assets/{$asset->asset_number}/submit-verification")
            ->assertOk()
            ->assertJsonPath('verification.status', 'pending');

        $this->assertSame('pending', $asset->fresh()->status);
        $this->assertDatabaseHas('verification_requests', [
            'asset_id' => $asset->id, 'status' => 'pending',
        ]);
    }

    public function test_submit_for_verification_rejects_non_drafts_duplicates_and_non_owners(): void
    {
        $owner = $this->kycUser();
        $other = $this->kycUser();
        $asset = $this->createAsset($owner, ['status' => 'approved']);

        $this->withHeaders($this->jwtHeaders($other))
            ->postJson("/api/v1/assets/{$asset->asset_number}/submit-verification")
            ->assertStatus(403);

        $headers = $this->jwtHeaders($owner);

        $this->withHeaders($headers)
            ->postJson("/api/v1/assets/{$asset->asset_number}/submit-verification")
            ->assertStatus(422); // approved assets cannot be (re)submitted

        $draft = $this->createAsset($owner);

        $this->withHeaders($headers)
            ->postJson("/api/v1/assets/{$draft->asset_number}/submit-verification")->assertOk();

        // Simulate an admin resetting the asset to draft — a pending
        // verification request already exists, so resubmission is a 409
        // (refresh first: the in-memory model still says 'draft', so a plain
        // update() would be a no-op against the DB's 'pending')
        $draft->refresh()->update(['status' => 'draft']);

        $this->withHeaders($headers)
            ->postJson("/api/v1/assets/{$draft->asset_number}/submit-verification")
            ->assertStatus(409);
    }

    // ── Stolen reports ────────────────────────────────────────────────────

    public function test_report_stolen_creates_report_and_flags_vehicle(): void
    {
        $user = $this->kycUser();
        $asset = $this->createAsset($user, [
            'asset_type' => 'vehicle',
            'asset_number' => Asset::generateAssetNumber('vehicle'),
        ]);

        Vehicle::create([
            'asset_id' => $asset->id, 'make' => 'Toyota', 'model' => 'Hilux',
            'year' => 2019, 'color' => 'White', 'vehicle_type' => 'truck',
            'plate_number' => 'STL001AA',
        ]);

        $this->withHeaders($this->jwtHeaders($user))
            ->postJson("/api/v1/assets/{$asset->asset_number}/report-stolen", [
                'description' => 'Snatched at gunpoint around Ikeja under-bridge.',
                'date_stolen' => now()->toDateString(),
                'last_seen_location' => 'Ikeja, Lagos',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('stolen_reports', [
            'asset_id' => $asset->id, 'status' => 'active', 'reported_by' => $user->id,
        ]);
        $this->assertTrue((bool) $asset->fresh()->vehicle->is_stolen);
    }

    public function test_report_stolen_rejects_duplicates_and_short_descriptions(): void
    {
        $user = $this->kycUser();
        $headers = $this->jwtHeaders($user);

        $asset = $this->createAsset($user, [
            'asset_type' => 'vehicle',
            'asset_number' => Asset::generateAssetNumber('vehicle'),
        ]);
        Vehicle::create([
            'asset_id' => $asset->id, 'make' => 'Toyota', 'model' => 'Hilux',
            'year' => 2019, 'color' => 'White', 'vehicle_type' => 'truck',
        ]);

        $payload = [
            'description' => 'Stolen from the church parking lot last night.',
            'date_stolen' => now()->toDateString(),
        ];

        $this->withHeaders($headers)
            ->postJson("/api/v1/assets/{$asset->asset_number}/report-stolen", $payload)->assertCreated();

        $this->withHeaders($headers)
            ->postJson("/api/v1/assets/{$asset->asset_number}/report-stolen", $payload)->assertStatus(409);

        $other = $this->createAsset($user, [
            'asset_type' => 'vehicle',
            'asset_number' => Asset::generateAssetNumber('vehicle'),
        ]);
        Vehicle::create([
            'asset_id' => $other->id, 'make' => 'Honda', 'model' => 'Civic',
            'year' => 2018, 'color' => 'Blue', 'vehicle_type' => 'car',
        ]);

        $this->withHeaders($headers)
            ->postJson("/api/v1/assets/{$other->asset_number}/report-stolen", [
                'description' => 'too short',
                'date_stolen' => now()->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['description']);
    }

    public function test_report_stolen_forbids_non_owners(): void
    {
        $owner = $this->kycUser();
        $asset = $this->createAsset($owner);
        $other = $this->kycUser();

        $this->withHeaders($this->jwtHeaders($other))
            ->postJson("/api/v1/assets/{$asset->asset_number}/report-stolen", [
                'description' => 'I am reporting this asset as stolen right now.',
                'date_stolen' => now()->toDateString(),
            ])
            ->assertStatus(403);
    }

    public function test_mark_found_recovers_the_asset(): void
    {
        $user = $this->kycUser();
        $asset = $this->createAsset($user, [
            'asset_type' => 'electronics',
            'asset_number' => Asset::generateAssetNumber('electronics'),
        ]);

        Electronics::create([
            'asset_id' => $asset->id, 'brand' => 'Apple', 'model' => 'MacBook Pro',
            'serial_number' => 'C02X1234',
        ]);

        StolenReport::create([
            'asset_id' => $asset->id, 'reported_by' => $user->id,
            'description' => 'Stolen from the office bag during transit.',
            'date_stolen' => now()->subDay()->toDateString(),
            'status' => 'active',
        ]);

        $headers = $this->jwtHeaders($user);

        $this->withHeaders($headers)
            ->postJson("/api/v1/assets/{$asset->asset_number}/mark-found")
            ->assertOk();

        $this->assertSame('recovered', $asset->fresh()->stolenReports()->first()->status);
        $this->assertFalse((bool) $asset->fresh()->electronics->is_stolen);

        // No active report remains — a second call is a 404
        $this->withHeaders($headers)
            ->postJson("/api/v1/assets/{$asset->asset_number}/mark-found")
            ->assertStatus(404);
    }
}
