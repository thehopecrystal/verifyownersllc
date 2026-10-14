<?php

namespace Tests\Feature\Api;

use App\Models\Referral;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class RegistrationLoginTest extends TestCase
{
    use InteractsWithApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'username' => 'testuser'.random_int(1000, 9999),
            'email' => 'user'.random_int(10000, 99999).'@example.test',
            'phone' => '08012345678',
            'password' => self::API_PASSWORD,
            'password_confirmation' => self::API_PASSWORD,
            'terms' => '1',
        ], $overrides);
    }

    public function test_register_rejects_duplicate_email_and_username(): void
    {
        $this->newUser(['email' => 'taken@example.test', 'username' => 'takenuser']);

        $this->postJson('/api/v1/auth/register', $this->validPayload([
            'email' => 'taken@example.test',
        ]))->assertStatus(422)->assertJsonValidationErrors(['email']);

        $this->postJson('/api/v1/auth/register', $this->validPayload([
            'username' => 'takenuser',
        ]))->assertStatus(422)->assertJsonValidationErrors(['username']);
    }

    public function test_register_validates_terms_phone_and_password(): void
    {
        $this->postJson('/api/v1/auth/register', $this->validPayload(['terms' => '0']))
            ->assertStatus(422)->assertJsonValidationErrors(['terms']);

        $this->postJson('/api/v1/auth/register', $this->validPayload(['phone' => 'not-a-phone!']))
            ->assertStatus(422)->assertJsonValidationErrors(['phone']);

        $this->postJson('/api/v1/auth/register', $this->validPayload([
            'password' => 'short', 'password_confirmation' => 'short',
        ]))->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_register_creates_account_and_returns_usable_token(): void
    {
        Notification::fake();

        $referrer = $this->newUser(['username' => 'referreruser']);

        $payload = $this->validPayload([
            'referral_code' => $referrer->referral_code,
        ]);

        $response = $this->postJson('/api/v1/auth/register', $payload)
            ->assertStatus(201)
            ->assertJsonStructure(['message', 'token', 'token_type', 'user'])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('email_verification_required', true)
            ->assertJsonPath('user.email', $payload['email']);

        // Account persisted — unverified until the emailed link is clicked
        $user = User::where('email', $payload['email'])->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertSame($payload['username'], $user->username);

        // Referral captured and the referrer credited
        $this->assertSame($referrer->id, $user->referred_by);
        $this->assertSame(1, $referrer->fresh()->referral_count);
        $this->assertDatabaseHas('referrals', [
            'referrer_id' => $referrer->id,
            'referred_id' => $user->id,
            'status' => 'pending',
        ]);

        // The free plan is assigned automatically so the account is usable
        $freePlan = SubscriptionPlan::where('slug', 'free')->firstOrFail();
        $this->assertDatabaseHas('user_subscriptions', [
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'status' => 'active',
        ]);

        // Verification email + welcome email dispatched
        Notification::assertSentTo($user, VerifyEmail::class);
        Notification::assertSentTo($user, WelcomeNotification::class);

        // The returned token authenticates the new user immediately
        $this->resetAuth();
        $this->flushHeaders();

        $this->withHeaders(['Authorization' => 'Bearer '.$response->json('token')])
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('email', $payload['email']);
    }

    public function test_register_without_referral_code_skips_referral_flow(): void
    {
        $this->postJson('/api/v1/auth/register', $this->validPayload())
            ->assertStatus(201)
            ->assertJsonPath('email_verification_required', true);

        $this->assertDatabaseCount('referrals', 0);
    }

    public function test_tokens_expire_after_24_hours(): void
    {
        $user = $this->newUser();

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => self::API_PASSWORD,
        ])->json('token');

        $payload = JWTAuth::setToken($token)->getPayload();

        // JWT_TTL=1440 (24 hours) — exp must sit exactly one day after iat
        $this->assertSame(86400, (int) $payload['exp'] - (int) $payload['iat']);
    }

    public function test_forgot_password_response_does_not_reveal_accounts(): void
    {
        Notification::fake();

        $user = $this->newUser();

        $generic = 'If that email is registered, a reset link has been sent.';

        // Registered and unknown addresses receive the identical response...
        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ghost@example.test'])->assertOk();

        $this->assertSame($generic, $known->json('message'));
        $this->assertSame($known->json('message'), $unknown->json('message'));

        // ...but only the registered address actually receives the email
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();

        $user = $this->newUser();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])
            ->assertOk();

        // Reset-link request is audited
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'password_reset_link_requested_api',
            'description' => "Password reset link requested via API for {$user->email}",
        ]);

        Notification::assertSentTo($user, ResetPassword::class);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->assertNotNull($token);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertOk();

        // Successful reset is audited (parity with the web flow)
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'password_reset_api',
            'model_id' => $user->id,
        ]);

        // Old password no longer works; the new one does
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email, 'password' => self::API_PASSWORD,
        ])->assertStatus(422);

        $this->resetAuth();

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email, 'password' => 'brand-new-pass',
        ])->assertOk();
    }

    public function test_reset_rejects_invalid_token(): void
    {
        $user = $this->newUser();

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Unable to reset the password. The reset link is invalid or has expired.');

        // Failed reset attempts are audited too
        $this->assertDatabaseHas('audit_logs', ['action' => 'password_reset_failed_api']);
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        $user = $this->newUser();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $user->email, 'password' => 'wrong-pass',
            ])->assertStatus(422);
        }

        // The 11th attempt within the same minute is throttled — even with
        // correct credentials
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email, 'password' => self::API_PASSWORD,
        ])->assertStatus(429);
    }
}
