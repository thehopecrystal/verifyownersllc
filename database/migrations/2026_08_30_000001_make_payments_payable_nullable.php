<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Wallet top-up payments have no payable entity, so payable_type /
     * payable_id must allow NULL. MySQL's non-strict mode previously masked
     * this by inserting empty strings. Fresh installs already get nullable
     * morphs from the original migration — this only upgrades existing ones.
     */
    public function up(): void
    {
        $payableType = collect(Schema::getColumns('payments'))->firstWhere('name', 'payable_type');

        if ($payableType === null || ($payableType['nullable'] ?? false)) {
            return; // already nullable
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->string('payable_type')->nullable()->change();
            $table->unsignedBigInteger('payable_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('payable_type')->nullable(false)->change();
            $table->unsignedBigInteger('payable_id')->nullable(false)->change();
        });
    }
};
