<?php

namespace Tests\Feature;

use App\Models\VerificationRequest;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use InteractsWithApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    // ── Access control ────────────────────────────────────────────────────

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_non_admins_are_forbidden_and_the_attempt_is_audited(): void
    {
        $user = $this->kycUser();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'unauthorized_admin_access',
        ]);
    }

    public function test_admin_dashboard_renders_with_stats(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats');
    }

    public function test_super_admin_area_is_restricted_to_super_admins(): void
    {
        $admin = $this->adminUser(['role' => 'admin']); // plain admin
        $super = $this->adminUser();                    // super admin

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertStatus(403);

        $this->actingAs($super)
            ->get(route('admin.settings.index'))
            ->assertOk();
    }

    // ── Users ─────────────────────────────────────────────────────────────

    public function test_users_listing_and_profile(): void
    {
        $admin = $this->adminUser();
        $user = $this->kycUser(['name' => 'Listing Target']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Listing Target');

        $this->actingAs($admin)
            ->get(route('admin.users.show', $user))
            ->assertOk();
    }

    public function test_toggle_status_suspends_and_restores_a_user(): void
    {
        $admin = $this->adminUser();
        $user = $this->kycUser();

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-status', $user))
            ->assertRedirect();

        $this->assertFalse((bool) $user->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-status', $user->fresh()))
            ->assertRedirect();

        $this->assertTrue((bool) $user->fresh()->is_active);
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.users.toggle-status', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertTrue((bool) $admin->fresh()->is_active);
    }

    public function test_update_role_and_approve_kyc(): void
    {
        $admin = $this->adminUser();
        $user = $this->verifiedUser(); // KYC pending

        $this->actingAs($admin)
            ->post(route('admin.users.role', $user), ['role' => 'admin'])
            ->assertRedirect();

        $this->assertSame('admin', $user->fresh()->role);

        $this->actingAs($admin)
            ->post(route('admin.users.kyc.approve', $user))
            ->assertRedirect();

        $this->assertSame('verified', $user->fresh()->kyc_status);
        $this->assertNotNull($user->fresh()->kyc_verified_at);
    }

    // ── Assets & verification workflow ────────────────────────────────────

    public function test_asset_listing_with_search_filter(): void
    {
        $admin = $this->adminUser();
        $owner = $this->kycUser();
        $asset = $this->createAsset($owner, ['title' => 'Zen Garden Plot']);

        $this->actingAs($admin)
            ->get(route('admin.assets.index'))
            ->assertOk()
            ->assertSee('Zen Garden Plot');

        $this->actingAs($admin)
            ->get(route('admin.assets.index', ['search' => 'Zen']))
            ->assertOk()
            ->assertSee('Zen Garden Plot');

        $this->actingAs($admin)
            ->get(route('admin.assets.show', $asset))
            ->assertOk();
    }

    public function test_admin_can_approve_an_asset(): void
    {
        $admin = $this->adminUser();
        $owner = $this->kycUser();
        $asset = $this->createAsset($owner);

        $this->actingAs($admin)
            ->put(route('admin.assets.update', $asset), [
                'title' => $asset->title,
                'status' => 'approved',
                'state' => 'Lagos',
            ])
            ->assertRedirect(route('admin.assets.show', $asset));

        $this->assertSame('approved', $asset->fresh()->status);
        $this->assertNotNull($asset->fresh()->approved_at);
        $this->assertSame($admin->id, $asset->fresh()->approved_by);
    }

    public function test_verification_approval_issues_certificate(): void
    {
        $admin = $this->adminUser();
        $owner = $this->kycUser();
        $asset = $this->createAsset($owner);

        $verification = VerificationRequest::create([
            'asset_id' => $asset->id,
            'requested_by' => $owner->id,
            'reference' => 'VER-TEST-001',
            'status' => 'pending',
            'current_stage' => 'document_submission',
            'stage_order' => 1,
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.verifications.status', $verification), ['status' => 'approved'])
            ->assertRedirect();

        $this->assertSame('approved', $verification->fresh()->status);
        $this->assertSame('approved', $asset->fresh()->status);
        $this->assertDatabaseHas('certificates', ['asset_id' => $asset->id]);
    }
}
