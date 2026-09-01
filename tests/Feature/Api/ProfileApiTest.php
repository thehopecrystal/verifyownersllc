<?php

namespace Tests\Feature\Api;

use App\Models\LoginDevice;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use InteractsWithApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_profile_returns_current_user(): void
    {
        $user = $this->verifiedUser(['name' => 'Ada Obi']);

        $this->withHeaders($this->jwtHeaders($user))
            ->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('name', 'Ada Obi')
            ->assertJsonMissing(['password']);
    }

    public function test_profile_update_changes_fields(): void
    {
        $user = $this->verifiedUser();

        $this->withHeaders($this->jwtHeaders($user))
            ->putJson('/api/v1/profile', [
                'name' => 'Ada Ngozi Obi',
                'phone' => '+234 801 234 5678',
                'address' => '12 Awolowo Road, Ikoyi',
                'state' => 'Lagos',
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Ada Ngozi Obi')
            ->assertJsonPath('user.state', 'Lagos');

        $this->assertSame('12 Awolowo Road, Ikoyi', $user->fresh()->address);
    }

    public function test_profile_update_rejects_taken_username_and_bad_phone(): void
    {
        $user = $this->verifiedUser(['username' => 'adaobi']);
        $taken = $this->verifiedUser(['username' => 'takenname']);
        $headers = $this->jwtHeaders($user);

        $this->assertNotSame($user->id, $taken->id);

        $this->withHeaders($headers)->putJson('/api/v1/profile', [
            'name' => 'Ada', 'username' => 'takenname',
        ])->assertStatus(422)->assertJsonValidationErrors(['username']);

        $this->withHeaders($headers)->putJson('/api/v1/profile', [
            'name' => 'Ada', 'phone' => 'not-a-phone',
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);

        $this->withHeaders($headers)->putJson('/api/v1/profile', [
            'name' => 'Ada', 'phone' => '+234 802 555 0110',
        ])->assertOk();
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = $this->verifiedUser();
        $headers = $this->jwtHeaders($user);

        $this->withHeaders($headers)->putJson('/api/v1/profile/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
        ])->assertStatus(422)->assertJsonValidationErrors(['current_password']);

        $this->withHeaders($headers)->putJson('/api/v1/profile/password', [
            'current_password' => self::API_PASSWORD,
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
        ])->assertOk();

        // The new password authenticates on the next login
        $this->jwtHeaders($user, 'new-secret-pass');
    }

    public function test_devices_listing_trust_and_removal(): void
    {
        $user = $this->verifiedUser();
        $device = LoginDevice::create([
            'user_id' => $user->id, 'device_hash' => 'hash-1', 'device_name' => 'iPhone 15',
            'ip_address' => '102.89.0.1', 'country' => 'Nigeria', 'city' => 'Lagos',
            'is_trusted' => false, 'last_seen_at' => now(), 'first_seen_at' => now(),
        ]);

        $headers = $this->jwtHeaders($user);

        $this->withHeaders($headers)
            ->getJson('/api/v1/profile/devices')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.device_name', 'iPhone 15')
            ->assertJsonPath('data.0.is_trusted', false);

        $this->withHeaders($headers)
            ->patchJson("/api/v1/profile/devices/{$device->id}/trust")
            ->assertOk()
            ->assertJsonPath('is_trusted', true);

        $this->assertTrue((bool) $device->fresh()->is_trusted);

        $this->withHeaders($headers)
            ->deleteJson("/api/v1/profile/devices/{$device->id}")
            ->assertOk();

        $this->assertDatabaseMissing('login_devices', ['id' => $device->id]);
    }

    public function test_cannot_manage_another_users_device(): void
    {
        $owner = $this->verifiedUser();
        $device = LoginDevice::create([
            'user_id' => $owner->id, 'device_hash' => 'hash-2', 'device_name' => 'Pixel 8',
            'ip_address' => '102.89.0.9', 'is_trusted' => false,
            'last_seen_at' => now(), 'first_seen_at' => now(),
        ]);
        $other = $this->verifiedUser();

        $this->withHeaders($this->jwtHeaders($other))
            ->patchJson("/api/v1/profile/devices/{$device->id}/trust")
            ->assertStatus(403);

        $this->withHeaders($this->jwtHeaders($other))
            ->deleteJson("/api/v1/profile/devices/{$device->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('login_devices', ['id' => $device->id]);
    }
}
