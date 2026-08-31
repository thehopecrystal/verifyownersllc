<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_users_get_free_plan(): void
    {
        $this->seed(DatabaseSeeder::class);

        $freePlan = SubscriptionPlan::where('slug', 'free')->first();
        $this->assertNotNull($freePlan, 'Free plan should be seeded');

        foreach (['admin@verifyowners.com', 'verifier@verifyowners.com', 'user@verifyowners.com'] as $email) {
            $user = User::where('email', $email)->first();
            $this->assertNotNull($user, "User {$email} should be seeded");

            $sub = UserSubscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->first();
            $this->assertNotNull($user, "User {$email} should exist");
            $this->assertNotNull($sub, "User {$email} should have an active subscription");
            $this->assertSame($freePlan->id, $sub->plan_id);
            $this->assertTrue($sub->ends_at->isFuture(), 'Subscription should not be expired');
        }
    }

    public function test_seeder_is_idempotent_for_subscriptions(): void
    {
        // Run the seeder twice — should not create duplicate subscriptions
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        foreach (['admin@verifyowners.com', 'user@verifyowners.com'] as $email) {
            $user = User::where('email', $email)->first();
            $count = UserSubscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->count();
            $this->assertSame(1, $count, "User {$email} should have exactly one active subscription after re-seeding");
        }
    }
}
