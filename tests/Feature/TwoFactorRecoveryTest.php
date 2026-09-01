<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\AuthManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorRecoveryTest extends TestCase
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

    private function makeUser(): User
    {
        return User::factory()->create([
            'email' => '2fa-user@example.com',
            'password' => 'secret-password',
        ]);
    }

    private function authHeader(User $user): array
    {
        $this->resetAuth();

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->json('token');

        return ['Authorization' => "Bearer {$token}"];
    }

    /** Enable 2FA for a user through the API flow; returns the plaintext codes. */
    private function enableTwoFactorViaApi(User $user): array
    {
        $headers = $this->authHeader($user);

        $setup = $this->withHeaders($headers)->postJson('/api/v1/two-factor/setup');
        $setup->assertOk();
        $secret = $setup->json('secret');

        $otp = (new Google2FA)->getCurrentOtp($secret);

        $enable = $this->withHeaders($headers)
            ->postJson('/api/v1/two-factor/enable', ['code' => $otp]);

        $enable->assertOk();

        return $enable->json('recovery_codes');
    }

    public function test_enabling_two_factor_returns_one_time_recovery_codes(): void
    {
        $user = $this->makeUser();

        $codes = $this->enableTwoFactorViaApi($user);

        $this->assertCount(8, $codes);
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^[A-Z2-9]{5}-[A-Z2-9]{5}$/', $code);
        }

        // Codes must be stored encrypted — the raw DB value is not plaintext
        $raw = DB::table('users')->where('id', $user->id)->value('two_factor_recovery_codes');
        $this->assertNotNull($raw);
        $this->assertStringNotContainsString($codes[0], $raw);

        $user->refresh();
        $this->assertSame(8, $user->recoveryCodesRemaining());
    }

    public function test_recovery_code_logs_in_and_is_consumed_after_use(): void
    {
        $user = $this->makeUser();
        $codes = $this->enableTwoFactorViaApi($user);

        // 2FA challenge issued when no code is provided
        $this->resetAuth();
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertStatus(401)->assertJsonPath('two_factor_required', true);

        // A wrong recovery code is rejected
        $this->resetAuth();
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
            'recovery_code' => 'ZZZZZ-ZZZZZ',
        ])->assertStatus(422);

        // A valid recovery code logs in and is consumed (single use)
        $this->resetAuth();
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
            'recovery_code' => $codes[0],
        ])->assertOk()->assertJsonPath('token_type', 'Bearer');

        $this->assertSame(7, $user->fresh()->recoveryCodesRemaining());

        // The same code can never be used again
        $this->resetAuth();
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
            'recovery_code' => $codes[0],
        ])->assertStatus(422);
    }

    public function test_totp_code_still_works_alongside_recovery_codes(): void
    {
        $user = $this->makeUser();
        $this->enableTwoFactorViaApi($user);

        $secret = $user->fresh()->two_factor_secret;
        $otp = (new Google2FA)->getCurrentOtp($secret);

        $this->resetAuth();
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
            'totp_code' => $otp,
        ])->assertOk()->assertJsonPath('user.two_factor_enabled', true);

        // TOTP login does not consume recovery codes
        $this->assertSame(8, $user->fresh()->recoveryCodesRemaining());
    }

    public function test_regenerating_codes_invalidates_old_ones(): void
    {
        $user = $this->makeUser();
        $oldCodes = $this->enableTwoFactorViaApi($user);

        $headers = $this->authHeader($user);

        // Wrong password is rejected
        $this->withHeaders($headers)
            ->postJson('/api/v1/two-factor/recovery-codes', ['password' => 'wrong-password'])
            ->assertStatus(422);

        $response = $this->withHeaders($headers)
            ->postJson('/api/v1/two-factor/recovery-codes', ['password' => 'secret-password']);

        $response->assertOk();
        $newCodes = $response->json('recovery_codes');
        $this->assertCount(8, $newCodes);
        $this->assertNotContains($oldCodes[0], $newCodes);

        // Old code no longer works
        $this->resetAuth();
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
            'recovery_code' => $oldCodes[0],
        ])->assertStatus(422);

        // New code works
        $this->resetAuth();
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret-password',
            'recovery_code' => $newCodes[1],
        ])->assertOk();
    }

    public function test_web_challenge_accepts_a_recovery_code_and_grants_access(): void
    {
        $user = $this->makeUser();
        $user->forceFill([
            'two_factor_enabled' => true,
            'two_factor_secret' => (new Google2FA)->generateSecretKey(),
        ])->save();
        $codes = $user->generateRecoveryCodes();

        $this->actingAs($user);

        // 2FA gate blocks the protected page first
        $this->get(route('kyc.index'))->assertRedirect(route('two-factor.verify'));

        // A wrong recovery code is rejected
        $this->post(route('two-factor.verify.post'), ['code' => 'ZZZZZ-ZZZZZ'])
            ->assertSessionHasErrors('code');

        // A valid recovery code passes the challenge
        $this->post(route('two-factor.verify.post'), ['code' => $codes[0]])
            ->assertRedirect();

        $this->assertTrue(app('session.store')->get('2fa_passed'));

        // The protected page is now reachable
        $this->get(route('kyc.index'))->assertOk();

        // The code was consumed
        $this->assertSame(7, $user->fresh()->recoveryCodesRemaining());
    }

    public function test_web_show_codes_page_only_renders_from_flash(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['two_factor_enabled' => true, 'two_factor_secret' => (new Google2FA)->generateSecretKey()])->save();

        $this->actingAs($user)->get(route('two-factor.setup'));

        $secret = app('session.store')->get('2fa_setup_secret');
        $otp = (new Google2FA)->getCurrentOtp($secret);

        $this->post(route('two-factor.enable'), ['code' => $otp])
            ->assertRedirect(route('two-factor.codes'));

        // The codes page shows the flashed codes exactly once
        $response = $this->get(route('two-factor.codes'));
        $response->assertOk();

        // After the flash is consumed, the page redirects back to the profile
        $this->get(route('two-factor.codes'))->assertRedirect(route('profile'));
    }

    public function test_web_regenerate_requires_password(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['two_factor_enabled' => true, 'two_factor_secret' => (new Google2FA)->generateSecretKey()])->save();
        $codes = $user->generateRecoveryCodes();

        $this->actingAs($user);

        $this->post(route('two-factor.codes.regenerate'), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');

        $this->post(route('two-factor.codes.regenerate'), ['password' => 'secret-password'])
            ->assertRedirect(route('two-factor.codes'));

        // Old codes are dead
        $this->assertFalse($user->fresh()->verifyAndConsumeRecoveryCode($codes[0]));
        $this->assertSame(8, $user->fresh()->recoveryCodesRemaining());
    }

    public function test_disabling_two_factor_clears_recovery_codes(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['two_factor_enabled' => true, 'two_factor_secret' => (new Google2FA)->generateSecretKey()])->save();
        $user->generateRecoveryCodes();

        $this->actingAs($user)
            ->post(route('two-factor.disable'), ['password' => 'secret-password'])
            ->assertRedirect(route('profile'));

        $this->assertFalse($user->fresh()->two_factor_enabled);
        $this->assertNull($user->fresh()->two_factor_secret);
        $this->assertNull($user->fresh()->two_factor_recovery_codes);
    }
}
