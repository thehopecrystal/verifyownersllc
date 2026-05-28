<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->string('reference')->unique();
            $table->enum('status', ['draft', 'pending', 'in_review', 'inspection_scheduled', 'government_review', 'approved', 'rejected'])->default('draft');
            $table->enum('current_stage', [
                'document_submission',
                'document_review',
                'field_inspection',
                'government_verification',
                'final_approval',
            ])->default('document_submission');
            $table->integer('stage_order')->default(1);
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->integer('fraud_score')->default(0);
            $table->json('checklist')->nullable();
            $table->timestamp('inspection_scheduled_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'asset_id', 'assigned_to']);
        });

        Schema::create('verification_stage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('verification_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('stage');
            $table->string('action');
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_stage_logs');
        Schema::dropIfExists('verification_requests');
    }
};
