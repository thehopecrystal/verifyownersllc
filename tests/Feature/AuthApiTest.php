<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\AuthManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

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
        $this->app->make(AuthManager::class)->forgetGuards();

        $this->getJson('/api/v1/auth/me', $headers)->assertStatus(401);
    }
}
