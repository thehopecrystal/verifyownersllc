<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Wallet transactions — add missing composite index.
        // Driver-agnostic check (the previous raw `SHOW INDEX` query was
        // MySQL-only and broke sqlite/test runs).
        if (! Schema::hasIndex('wallet_transactions', 'wallet_transactions_user_id_created_at_index')) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('wallet_transactions', 'wallet_transactions_user_id_created_at_index')) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                $table->dropIndex(['user_id', 'created_at']);
            });
        }
    }
};
