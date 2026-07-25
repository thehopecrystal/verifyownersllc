<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Payments table — add missing indexes for performance
        Schema::table('payments', function (Blueprint $table) {
            // Index on reference for faster lookups (already unique, but explicit index helps)
            $table->index('reference')->nullable();

            // Index on status for filtered queries
            $table->index('status')->nullable();

            // Index on gateway for report filtering
            $table->index('gateway')->nullable();

            // Composite index for sorted listings
            $table->index(['status', 'created_at'])->nullable();

            // Composite index for gateway reports
            $table->index(['gateway', 'status'])->nullable();

            // Index on morph columns for polymorphic queries
            $table->index(['payable_type', 'payable_id'])->nullable();
        });

        // Wallet transactions — add missing indexes
        Schema::table('wallet_transactions', function (Blueprint $table) {
            // Index on user_id for transaction history queries
            $table->index('user_id')->nullable();

            // Composite index for sorted transaction history
            $table->index(['user_id', 'created_at'])->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['reference']);
            $table->dropIndex(['status']);
            $table->dropIndex(['gateway']);
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['gateway', 'status']);
            $table->dropIndex(['payable_type', 'payable_id']);
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['user_id', 'created_at']);
        });
    }
};
