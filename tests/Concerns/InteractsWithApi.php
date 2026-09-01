<?php

namespace Tests\Concerns;

use App\Models\Asset;
use App\Models\Certificate;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Auth\AuthManager;

/**
 * Shared helpers for the API feature tests: JWT header acquisition and
 * users in the various verification states the endpoint groups require.
 */
trait InteractsWithApi
{
    protected const API_PASSWORD = 'secret-password';

    /**
     * Emulate a fresh HTTP request cycle: reset auth guards AND the JWTAuth
     * singletons so a stale parsed token/user cannot leak across requests.
     */
    protected function resetAuth(): void
    {
        $this->app->make(AuthManager::class)->forgetGuards();
        $this->app->forgetInstance('tymon.jwt');
        $this->app->forgetInstance('tymon.jwt.auth');
    }

    /** Log in through the API and return Bearer auth headers. */
    protected function jwtHeaders(User $user, ?string $password = null): array
    {
        $this->resetAuth();

        // The test client keeps defaultHeaders across requests — without this,
        // a previously-set Authorization header would ride along on the login
        // call and cache the WRONG user on the shared JWT guard instance.
        $this->flushHeaders();

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => $password ?? self::API_PASSWORD,
        ])->json('token');

        $this->assertNotEmpty($token, 'Could not obtain a JWT token for the test user.');

        return ['Authorization' => "Bearer {$token}"];
    }

    protected function newUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => self::API_PASSWORD,
        ], $attributes));
    }

    protected function verifiedUser(array $attributes = []): User
    {
        $user = $this->newUser($attributes);

        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    protected function kycUser(array $attributes = []): User
    {
        $user = $this->verifiedUser($attributes);

        $user->forceFill([
            'kyc_status' => 'verified',
            'kyc_verified_at' => now(),
        ])->save();

        return $user;
    }

    /** KYC-verified user holding an active subscription (premium API access). */
    protected function premiumUser(array $attributes = []): User
    {
        $user = $this->kycUser($attributes);

        $plan = SubscriptionPlan::where('slug', 'free')->firstOrFail();

        UserSubscription::forceCreate([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(300),
        ]);

        return $user;
    }

    protected function adminUser(array $attributes = []): User
    {
        $user = $this->kycUser($attributes);

        // role is guarded — assign it explicitly
        $user->forceFill(['role' => $attributes['role'] ?? 'super_admin'])->save();

        return $user;
    }

    protected function createAsset(User $user, array $attributes = []): Asset
    {
        return Asset::create(array_merge([
            'user_id' => $user->id,
            'asset_number' => Asset::generateAssetNumber('land'),
            'asset_type' => 'land',
            'title' => 'Test Asset',
            'state' => 'Lagos',
            'country' => 'Nigeria',
            'status' => 'draft',
        ], $attributes));
    }

    protected function createCertificate(Asset $asset, array $attributes = []): Certificate
    {
        return Certificate::create(array_merge([
            'asset_id' => $asset->id,
            'user_id' => $asset->user_id,
            'certificate_number' => 'VC-TEST-'.strtoupper(bin2hex(random_bytes(5))),
            'hash' => bin2hex(random_bytes(32)),
            'issued_by' => $asset->user_id,
            'issued_at' => now(),
            'expires_at' => now()->addYear(),
            'is_revoked' => false,
        ], $attributes));
    }
}
