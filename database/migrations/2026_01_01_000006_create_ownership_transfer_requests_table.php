<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ownership_transfer_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('current_owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('reference')->unique();
            // New owner details (may or may not be a registered user)
            $table->foreignId('new_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('new_owner_name');
            $table->string('new_owner_email');
            $table->string('new_owner_phone');
            $table->text('new_owner_address')->nullable();
            $table->string('new_owner_id_type')->nullable();
            $table->string('new_owner_id_number')->nullable();
            // Transfer details
            $table->enum('transfer_type', ['sale', 'gift', 'inheritance', 'court_order', 'divorce_settlement', 'other'])->default('sale');
            $table->decimal('transfer_amount', 15, 2)->nullable();
            $table->string('transfer_currency')->default('NGN');
            $table->date('transfer_date')->nullable();
            $table->text('transfer_reason')->nullable();
            // Workflow
            $table->enum('status', [
                'draft',
                'pending_confirmation',
                'new_owner_confirmed',
                'in_review',
                'approved',
                'rejected',
                'completed',
                'cancelled',
            ])->default('draft');
            $table->string('confirmation_token')->nullable();
            $table->timestamp('new_owner_confirmed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'status']);
            $table->index(['current_owner_id', 'status']);
        });

        // History of all ownership changes
        Schema::create('ownership_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('transfer_request_id')->nullable()->constrained('ownership_transfer_requests')->nullOnDelete();
            $table->enum('transfer_type', ['initial', 'sale', 'gift', 'inheritance', 'court_order', 'divorce_settlement', 'other'])->default('initial');
            $table->date('transfer_date');
            $table->decimal('transfer_amount', 15, 2)->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ownership_history');
        Schema::dropIfExists('ownership_transfer_requests');
    }
};
