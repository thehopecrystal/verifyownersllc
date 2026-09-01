<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds 2FA recovery codes (encrypted JSON array on the users table) and
     * relaxes user_subscriptions.starts_at/ends_at to nullable so pending
     * subscriptions (created before payment completes) can be stored.
     *
     * The column changes to user_subscriptions only apply to existing MySQL
     * databases — fresh installs and SQLite (tests) get nullable columns from
     * the original create migration.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
        });

        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->dateTime('starts_at')->nullable()->change();
            $table->dateTime('ends_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('two_factor_recovery_codes');
        });

        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->dateTime('starts_at')->change();
            $table->dateTime('ends_at')->change();
        });
    }
};
