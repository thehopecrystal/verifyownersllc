<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\AuthManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SubscriptionExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function resetAuth(): void
    {
        $this->app->make(AuthManager::class)->forgetGuards();
        $this->app->forgetInstance('tymon.jwt');
        $this->app->forgetInstance('tymon.jwt.auth');
    }

    private function subscribe(User $user, string $status = 'active', ?Carbon $endsAt = null): UserSubscription
    {
        $plan = SubscriptionPlan::where('slug', 'free')->first();

        return UserSubscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => $status,
            'starts_at' => $status === 'active' ? now()->subDays(5) : null,
            'ends_at' => $endsAt,
        ]);
    }

    private function apiTokenFor(User $user): string
    {
        $this->resetAuth();

        return $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->json('token');
    }

    public function test_expired_subscription_is_rejected_by_the_api_gate(): void
    {
        $user = User::factory()->create([
            'email' => 'expired@example.com',
            'password' => 'secret-password',
            'email_verified_at' => now(),
        ]);
        $this->subscribe($user, 'active', now()->subDay());

        $token = $this->apiTokenFor($user);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/verifications')
            ->assertStatus(402)
            ->assertJsonPath('code', 'subscription_required');
    }

    public function test_pending_subscription_is_rejected_by_the_api_gate(): void
    {
        $user = User::factory()->create([
            'email' => 'pending@example.com',
            'password' => 'secret-password',
            'email_verified_at' => now(),
        ]);
        // Pending subscriptions have no starts_at/ends_at (nullable columns)
        $this->subscribe($user, 'pending', null);

        $token = $this->apiTokenFor($user);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/verifications')
            ->assertStatus(402);
    }

    public function test_unexpired_subscription_passes_the_api_gate(): void
    {
        $user = User::factory()->create([
            'email' => 'active@example.com',
            'password' => 'secret-password',
            'email_verified_at' => now(),
        ]);
        $this->subscribe($user, 'active', now()->addDays(30));

        $token = $this->apiTokenFor($user);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/verifications')
            ->assertOk();
    }

    public function test_web_gate_redirects_expired_subscription_to_pricing(): void
    {
        $user = User::factory()->create([
            'email' => 'web-expired@example.com',
            'email_verified_at' => now(),
        ]);
        $this->subscribe($user, 'active', now()->subDay());

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('pricing'));
    }

    public function test_has_active_subscription_reflects_expiry(): void
    {
        $user = User::factory()->create();
        $plan = SubscriptionPlan::where('slug', 'free')->first();

        $this->assertFalse($user->hasActiveSubscription(), 'No subscription yet');

        // An older subscription that is still within its window
        UserSubscription::query()->forceCreate([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now()->subDays(60),
            'ends_at' => now()->addDays(300),
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);
        $user->refresh();
        $this->assertTrue($user->hasActiveSubscription());

        // A newer subscription that has already expired — the newest row
        // defines the user's current plan state, so access must be blocked
        UserSubscription::query()->forceCreate([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now()->subDays(40),
            'ends_at' => now()->subDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user->refresh();
        $this->assertFalse($user->hasActiveSubscription());
    }

    public function test_expire_command_flips_stale_active_subscriptions(): void
    {
        $expiredOwner = User::factory()->create();
        $activeOwner = User::factory()->create();
        $pendingOwner = User::factory()->create();

        $expired = $this->subscribe($expiredOwner, 'active', now()->subDay());
        $this->subscribe($activeOwner, 'active', now()->addDay());
        $pending = $this->subscribe($pendingOwner, 'pending', null);

        $this->artisan('subscriptions:expire')->expectsOutputToContain('Expired 1 subscription(s).');

        $this->assertSame('expired', $expired->fresh()->status);
        $this->assertSame('active', UserSubscription::where('user_id', $activeOwner->id)->first()->status);
        $this->assertSame('pending', $pending->fresh()->status);
    }

    public function test_expire_command_dry_run_changes_nothing(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user, 'active', now()->subDay());

        $this->artisan('subscriptions:expire', ['--dry-run' => true])
            ->expectsOutputToContain('would be expired');

        $this->assertSame('active', UserSubscription::where('user_id', $user->id)->first()->status);
    }
}
