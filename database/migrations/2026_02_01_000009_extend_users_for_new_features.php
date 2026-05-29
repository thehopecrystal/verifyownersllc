<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 2FA enhancements
            $table->string('google2fa_secret')->nullable()->after('two_factor_secret');
            $table->string('sms_2fa_code')->nullable()->after('google2fa_secret');
            $table->dateTime('sms_2fa_expires_at')->nullable()->after('sms_2fa_code');

            // Device & fraud controls
            $table->boolean('device_alerts_enabled')->default(true)->after('sms_2fa_expires_at');
            $table->unsignedInteger('fraud_score')->default(0)->after('device_alerts_enabled');

            // Corporate account membership
            $table->foreignId('corporate_account_id')
                ->nullable()
                ->after('fraud_score')
                ->constrained('corporate_accounts')
                ->nullOnDelete();

            // Agent profile
            $table->boolean('agent_verified')->default(false)->after('corporate_account_id');

            // Localisation
            $table->string('preferred_language', 10)->default('en')->after('agent_verified');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['corporate_account_id']);

            $table->dropColumn([
                'google2fa_secret',
                'sms_2fa_code',
                'sms_2fa_expires_at',
                'device_alerts_enabled',
                'fraud_score',
                'corporate_account_id',
                'agent_verified',
                'preferred_language',
            ]);
        });
    }
};
