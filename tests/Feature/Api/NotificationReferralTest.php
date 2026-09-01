<?php

namespace Tests\Feature\Api;

use App\Models\Referral;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;

class NotificationReferralTest extends TestCase
{
    use InteractsWithApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /** Notifications live behind the subscription gate — use premium users. */
    private function notify(User $user, array $data = []): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\KycStatusChanged',
            'data' => array_merge(['title' => 'KYC', 'message' => 'Status updated'], $data),
        ]);
    }

    public function test_notifications_index_with_unread_count(): void
    {
        $user = $this->premiumUser();
        $this->notify($user);
        $this->notify($user, ['title' => 'Transfer']);

        $this->withHeaders($this->jwtHeaders($user))
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('unread_count', 2);
    }

    public function test_mark_read_and_mark_all_read(): void
    {
        $user = $this->premiumUser();
        $n1 = $this->notify($user);
        $n2 = $this->notify($user);

        $headers = $this->jwtHeaders($user);

        $this->withHeaders($headers)
            ->postJson("/api/v1/notifications/{$n1->id}/mark-read")
            ->assertOk();

        $this->assertNotNull($n1->fresh()->read_at);
        $this->assertNull($n2->fresh()->read_at);

        $this->withHeaders($headers)
            ->postJson('/api/v1/notifications/mark-all-read')
            ->assertOk();

        $this->assertSame(0, $user->fresh()->unreadNotifications->count());
    }

    public function test_cannot_touch_another_users_notifications(): void
    {
        $owner = $this->premiumUser();
        $n = $this->notify($owner);
        $other = $this->premiumUser();

        $headers = $this->jwtHeaders($other);

        $this->withHeaders($headers)
            ->postJson("/api/v1/notifications/{$n->id}/mark-read")
            ->assertStatus(404);

        $this->withHeaders($headers)
            ->deleteJson("/api/v1/notifications/{$n->id}")
            ->assertStatus(404);

        $this->assertNull($n->fresh()->read_at);
    }

    public function test_destroy_removes_notification(): void
    {
        $user = $this->premiumUser();
        $n = $this->notify($user);

        $this->withHeaders($this->jwtHeaders($user))
            ->deleteJson("/api/v1/notifications/{$n->id}")
            ->assertOk();

        $this->assertDatabaseMissing('notifications', ['id' => $n->id]);
    }

    public function test_referrals_listing_shows_code_and_referred_users(): void
    {
        $referrer = $this->verifiedUser();
        $referred = $this->verifiedUser(['name' => 'New Joiner']);

        Referral::create([
            'referrer_id' => $referrer->id,
            'referred_id' => $referred->id,
            'code' => $referrer->referral_code,
            'status' => 'pending',
            'reward_amount' => 0,
        ]);

        $this->withHeaders($this->jwtHeaders($referrer))
            ->getJson('/api/v1/referrals')
            ->assertOk()
            ->assertJsonPath('referral_code', $referrer->referral_code)
            ->assertJsonPath('stats.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.referred.name', 'New Joiner');
    }
}
