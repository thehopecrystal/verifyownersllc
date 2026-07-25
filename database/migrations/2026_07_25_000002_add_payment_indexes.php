<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Wallet transactions — add missing composite index
        $indexExists = collect(DB::select('SHOW INDEX FROM wallet_transactions'))
            ->pluck('Key_name')
            ->contains('wallet_transactions_user_id_created_at_index');

        if (!$indexExists) {
            Schema::table('wallet_transactions', function (Blueprint $table) {
                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });
    }
};
