<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // System roles
        $roles = [
            ['name' => 'Buyer', 'slug' => 'buyer', 'description' => 'Can purchase and receive assets', 'is_system' => true],
            ['name' => 'Seller', 'slug' => 'seller', 'description' => 'Can list and transfer assets', 'is_system' => true],
            ['name' => 'Agent', 'slug' => 'agent', 'description' => 'Facilitates asset transactions', 'is_system' => true],
            ['name' => 'Lawyer', 'slug' => 'lawyer', 'description' => 'Legal verification specialist', 'is_system' => true],
            ['name' => 'Surveyor', 'slug' => 'surveyor', 'description' => 'Land and property surveyor', 'is_system' => true],
            ['name' => 'Inspector', 'slug' => 'inspector', 'description' => 'Asset field inspector', 'is_system' => true],
            ['name' => 'Government Officer', 'slug' => 'government_officer', 'description' => 'Government verification authority', 'is_system' => true],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['slug' => $role['slug']], $role);
        }

        // Subscription plans (seeded before users so we can assign the free
        // plan to every seeded account, matching the web registration flow)
        $plans = [
            [
                'name' => 'Free',
                'slug' => 'free',
                'description' => 'Get started with basic asset registration',
                'price' => 0,
                'duration_days' => 365,
                'asset_limit' => 3,
                'transfer_limit' => 1,
                'features' => ['3 assets', '1 transfer/year', 'Basic verification', 'Digital certificate'],
                'priority_verification' => false,
                'sort_order' => 1,
            ],
            [
                'name' => 'Standard',
                'slug' => 'standard',
                'description' => 'Perfect for individuals with multiple assets',
                'price' => 5000,
                'duration_days' => 30,
                'asset_limit' => 20,
                'transfer_limit' => 10,
                'features' => ['20 assets', '10 transfers/month', 'Priority verification', 'QR certificates', 'Document vault', 'SMS alerts'],
                'priority_verification' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'description' => 'For businesses and high-volume transactions',
                'price' => 20000,
                'duration_days' => 30,
                'asset_limit' => 999,
                'transfer_limit' => 999,
                'features' => ['Unlimited assets', 'Unlimited transfers', 'Dedicated account manager', 'API access', 'Bulk operations', 'Custom reports', 'Escrow payments'],
                'priority_verification' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }

        // Seeded users — each gets the free plan by default, mirroring the
        // web/API registration flow. Idempotent: skips users that already
        // have an active subscription (so re-seeding never duplicates rows).
        $freePlan = SubscriptionPlan::where('slug', 'free')->first();

        $users = [
            [
                'email' => 'admin@verifyowners.com',
                'name' => 'Super Admin',
                'phone' => '+234 800 000 0001',
                'password' => Hash::make('Admin@123456'),
                'role' => 'super_admin',
                'kyc_status' => 'verified',
                'kyc_verified_at' => now(),
                'is_active' => true,
                'email_verified_at' => now(),
            ],
            [
                'email' => 'verifier@verifyowners.com',
                'name' => 'Verification Officer',
                'phone' => '+234 800 000 0002',
                'password' => Hash::make('Admin@123456'),
                'role' => 'admin',
                'kyc_status' => 'verified',
                'kyc_verified_at' => now(),
                'is_active' => true,
                'email_verified_at' => now(),
            ],
            [
                'email' => 'user@verifyowners.com',
                'name' => 'John Adeyemi',
                'phone' => '+234 800 000 0003',
                'password' => Hash::make('User@123456'),
                'role' => 'user',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        ];

        foreach ($users as $attrs) {
            $user = User::updateOrCreate(['email' => $attrs['email']], $attrs);

            if ($freePlan && ! $user->subscription()->exists()) {
                UserSubscription::create([
                    'user_id' => $user->id,
                    'plan_id' => $freePlan->id,
                    'status' => 'active',
                    'starts_at' => now(),
                    'ends_at' => now()->addDays($freePlan->duration_days),
                ]);
            }
        }

        // Platform settings
        $settings = [
            ['key' => 'app_name', 'value' => 'VerifyOwners', 'group' => 'general'],
            ['key' => 'app_description', 'value' => "Africa's Trusted Asset & Ownership Verification Network", 'group' => 'general'],
            ['key' => 'app_email', 'value' => 'support@verifyowners.com', 'group' => 'general'],
            ['key' => 'app_phone', 'value' => '+234 800 000 0000', 'group' => 'general'],
            ['key' => 'app_address', 'value' => 'Lagos, Nigeria', 'group' => 'general'],
            ['key' => 'paystack_enabled', 'value' => '1', 'group' => 'payment'],
            ['key' => 'flutterwave_enabled', 'value' => '0', 'group' => 'payment'],
            ['key' => 'stripe_enabled', 'value' => '0', 'group' => 'payment'],
            ['key' => 'google_login_enabled', 'value' => '0', 'group' => 'auth'],
            ['key' => 'facebook_login_enabled', 'value' => '0', 'group' => 'auth'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        $this->command->info('✅ Database seeded successfully!');
        $this->command->info('');
        $this->command->info('🔐 Login credentials:');
        $this->command->info('   Super Admin: admin@verifyowners.com / Admin@123456');
        $this->command->info('   Verifier:    verifier@verifyowners.com / Admin@123456');
        $this->command->info('   Test User:   user@verifyowners.com / User@123456');
    }
}
