<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escrow_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_request_id')
                ->constrained('ownership_transfer_requests')
                ->cascadeOnDelete();
            $table->foreignId('payer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('payee_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 10)->default('NGN');
            $table->enum('status', [
                'pending',
                'funded',
                'held',
                'released',
                'refunded',
                'disputed',
            ])->default('pending');
            $table->string('payment_reference')->nullable()->unique();
            $table->dateTime('funded_at')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->dateTime('refunded_at')->nullable();
            $table->text('dispute_reason')->nullable();
            $table->timestamps();

            $table->index(['transfer_request_id', 'status']);
            $table->index(['payer_id', 'status']);
            $table->index(['payee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escrow_transactions');
    }
};
