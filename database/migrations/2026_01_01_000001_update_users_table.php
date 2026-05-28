<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('avatar')->nullable()->after('phone');
            $table->text('address')->nullable()->after('avatar');
            $table->string('state')->nullable()->after('address');
            $table->string('country')->default('Nigeria')->after('state');
            $table->enum('role', ['super_admin', 'admin', 'user'])->default('user')->after('country');
            $table->json('sub_roles')->nullable()->after('role');
            $table->enum('kyc_status', ['unverified', 'pending', 'verified', 'rejected'])->default('unverified')->after('sub_roles');
            $table->timestamp('kyc_verified_at')->nullable()->after('kyc_status');
            $table->boolean('two_factor_enabled')->default(false)->after('kyc_verified_at');
            $table->string('two_factor_secret')->nullable()->after('two_factor_enabled');
            $table->boolean('is_active')->default(true)->after('two_factor_secret');
            $table->decimal('wallet_balance', 12, 2)->default(0)->after('is_active');
            $table->string('google_id')->nullable()->after('wallet_balance');
            $table->string('facebook_id')->nullable()->after('google_id');
            $table->string('nin')->nullable()->after('facebook_id');
            $table->string('bvn')->nullable()->after('nin');
            $table->timestamp('last_login_at')->nullable()->after('bvn');
            $table->string('last_login_ip')->nullable()->after('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'avatar', 'address', 'state', 'country', 'role', 'sub_roles',
                'kyc_status', 'kyc_verified_at', 'two_factor_enabled', 'two_factor_secret',
                'is_active', 'wallet_balance', 'google_id', 'facebook_id', 'nin', 'bvn',
                'last_login_at', 'last_login_ip',
            ]);
        });
    }
};
