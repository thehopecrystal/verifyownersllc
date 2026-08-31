<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\AuthManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\JWT;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed subscription plans so registration auto-assigns a free plan
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class]);
    }

    /**
     * Emulate a fresh HTTP request cycle: reset auth guards AND the JWTAuth
     * singleton so the stale parsed token doesn't leak across requests.
     */
    private function resetAuth(): void
    {
        $this->app->make(AuthManager::class)->forgetGuards();
        // The JWTGuard uses 'tymon.jwt' (JWT) while the JWTAuth facade
        // resolves 'tymon.jwt.auth' (JWTAuth) — both are singletons that
        // retain a stale parsed token across simulated requests.
        $this->app->forgetInstance('tymon.jwt');
        $this->app->forgetInstance('tymon.jwt.auth');
    }

    public function test_login_returns_jwt_token(): void
    {
        $user = User::factory()->create([
            'email' => 'api-user@example.com',
            'password' => 'secret-password',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'api-user@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', 'api-user@example.com');

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_rejects_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'api-user@example.com',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'api-user@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(422);
    }

    public function test_me_requires_a_token(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_me_returns_profile_for_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'api-user@example.com',
            'password' => 'secret-password',
        ]);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'api-user@example.com',
            'password' => 'secret-password',
        ])->json('token');

        $this->getJson('/api/v1/auth/me', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonPath('email', 'api-user@example.com');
    }

    public function test_logout_invalidates_the_token(): void
    {
        User::factory()->create([
            'email' => 'api-user@example.com',
            'password' => 'secret-password',
        ]);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'api-user@example.com',
            'password' => 'secret-password',
        ])->json('token');

        $headers = ['Authorization' => 'Bearer '.$token];

        $this->postJson('/api/v1/auth/logout', [], $headers)->assertOk();

        // Feature tests reuse the same app instance across requests, so the
        // JWT guard would return its cached user without re-checking the
        // (now blacklisted) token. Production resolves a fresh guard per
        // request — reset guards to emulate that here.
        $this->resetAuth();

        $this->getJson('/api/v1/auth/me', $headers)->assertStatus(401);
    }

    public function test_register_creates_account_and_returns_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'API User',
            'username' => 'apiuser',
            'email' => 'register@example.com',
            'phone' => '08012345678',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'register@example.com');

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('users', ['email' => 'register@example.com', 'username' => 'apiuser']);

        // Free plan is auto-assigned and active
        $user = User::where('email', 'register@example.com')->first();
        $this->assertDatabaseHas('user_subscriptions', ['user_id' => $user->id, 'status' => 'active']);

        // The token authenticates immediately
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$response->json('token')])
            ->assertOk()
            ->assertJsonPath('email', 'register@example.com');
    }

    public function test_register_with_referral_code_records_referral(): void
    {
        $referrer = User::factory()->create();
        $referrer->forceFill(['referral_code' => 'REF123456789'])->save();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Referred User',
            'username' => 'referreduser',
            'email' => 'referred@example.com',
            'phone' => '08098765432',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
            'referral_code' => 'REF123456789',
        ])->assertCreated();

        $this->assertDatabaseHas('referrals', ['referrer_id' => $referrer->id, 'status' => 'pending']);
        $this->assertSame(1, $referrer->fresh()->referral_count);
    }

    public function test_register_validates_input(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'X'])->assertStatus(422);

        // Duplicate email is rejected
        User::factory()->create(['email' => 'taken@example.com']);
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Another User',
            'username' => 'anotheruser',
            'email' => 'taken@example.com',
            'phone' => '08012345678',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
        ])->assertStatus(422);
    }

    public function test_refresh_issues_new_token_and_blacklists_old(): void
    {
        $user = User::factory()->create(['email' => 'refresh@example.com', 'password' => 'secret-password']);

        $old = $this->postJson('/api/v1/auth/login', [
            'email' => 'refresh@example.com',
            'password' => 'secret-password',
        ])->json('token');

        $new = $this->postJson('/api/v1/auth/refresh', [], ['Authorization' => 'Bearer '.$old])
            ->assertOk()
            ->json('token');

        $this->assertNotEmpty($new);
        $this->assertNotSame($old, $new);

        $this->resetAuth();

        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$old])->assertStatus(401);

        // Reset between requests so the JWT singleton doesn't carry the old token
        $this->resetAuth();

        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$new])->assertOk();
    }

    public function test_email_verification_flow(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Verify Me',
            'username' => 'verifyme',
            'email' => 'verifyme@example.com',
            'phone' => '08055555555',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
        ]);

        $token = $response->json('token');
        $user = User::where('email', 'verifyme@example.com')->first();
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->postJson('/api/v1/auth/email/resend', [], $headers)->assertOk();
        $this->postJson('/api/v1/auth/email/verify/'.$user->id.'/wronghash', [], $headers)->assertStatus(400);

        $this->postJson('/api/v1/auth/email/verify/'.$user->id.'/'.sha1($user->getEmailForVerification()), [], $headers)
            ->assertOk();

        $this->resetAuth();

        $this->getJson('/api/v1/auth/me', $headers)->assertOk()->assertJsonPath('email_verified', true);
    }

    public function test_profile_update_and_password_change(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Profile User',
            'username' => 'profileuser',
            'email' => 'profile@example.com',
            'phone' => '08011111111',
            'password' => 'old-password-1',
            'password_confirmation' => 'old-password-1',
            'terms' => '1',
        ]);

        $token = $response->json('token');
        $headers = ['Authorization' => 'Bearer '.$token];
        $user = User::where('email', 'profile@example.com')->first();

        // Verify email first — the profile endpoints are verified-gated
        $this->postJson('/api/v1/auth/email/verify/'.$user->id.'/'.sha1($user->getEmailForVerification()), [], $headers)
            ->assertOk();

        $this->putJson('/api/v1/profile', ['name' => 'Renamed User'], $headers)
            ->assertOk();

        $this->getJson('/api/v1/auth/me', $headers)->assertOk()->assertJsonPath('name', 'Renamed User');

        $this->putJson('/api/v1/profile/password', [
            'current_password' => 'old-password-1',
            'password' => 'new-password-9',
            'password_confirmation' => 'new-password-9',
        ], $headers)->assertOk();

        // Old password no longer works, new one does
        $this->postJson('/api/v1/auth/login', [
            'email' => 'profile@example.com',
            'password' => 'old-password-1',
        ])->assertStatus(422);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'profile@example.com',
            'password' => 'new-password-9',
        ])->assertOk();
    }

    public function test_kyc_verified_user_can_register_an_asset_via_api(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Asset Owner',
            'username' => 'assetowner',
            'email' => 'assetowner@example.com',
            'phone' => '08022222222',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
        ]);

        $token = $response->json('token');
        $headers = ['Authorization' => 'Bearer '.$token];
        $user = User::where('email', 'assetowner@example.com')->first();

        // Gate checks: unverified email + unverified KYC
        $this->postJson('/api/v1/assets/electronics', [
            'title' => 'iPhone 15 Pro', 'device_type' => 'smartphone',
            'brand' => 'Apple', 'model' => 'iPhone 15 Pro', 'imei' => '356789105012345',
        ], $headers)->assertStatus(403); // email not verified

        $this->postJson('/api/v1/auth/email/verify/'.$user->id.'/'.sha1($user->getEmailForVerification()), [], $headers)
            ->assertOk();

        $this->postJson('/api/v1/assets/electronics', [
            'title' => 'iPhone 15 Pro', 'device_type' => 'smartphone',
            'brand' => 'Apple', 'model' => 'iPhone 15 Pro', 'imei' => '356789105012345',
        ], $headers)->assertStatus(403); // KYC not verified

        $user->forceFill(['kyc_status' => 'verified'])->save();

        // The guard has the old (unverified) user cached — reset it
        $this->resetAuth();

        $resp = $this->postJson('/api/v1/assets/electronics', [
            'title' => 'iPhone 15 Pro', 'device_type' => 'smartphone',
            'brand' => 'Apple', 'model' => 'iPhone 15 Pro', 'imei' => '356789105012345',
        ], $headers);
        $resp->assertCreated()
            ->assertJsonPath('data.asset_number', fn ($number) => is_string($number) && str_starts_with($number, 'ELC-'));

        // Reset between requests so the JWT singleton doesn't carry stale state
        $this->resetAuth();

        $this->getJson('/api/v1/assets', $headers)
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }
}
