<?php

namespace Tests\Feature\Api;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;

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

    public function test_forgot_password_response_does_not_reveal_accounts(): void
    {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ghost@example.test'])
            ->assertOk();
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();

        $user = $this->newUser();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])
            ->assertOk();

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
        ])->assertStatus(422);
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
