<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paid subscriptions are created before payment completes, so 'pending'
     * must be a valid status. Fresh installs already get it from the original
     * migration; this upgrades existing (MySQL) databases. SQLite skips the
     * rebuild — test databases are always recreated from scratch.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->enum('status', ['pending', 'active', 'expired', 'cancelled'])->default('active')->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active')->change();
        });
    }
};
