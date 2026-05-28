<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('original_name');
            $table->enum('document_type', [
                'title_deed', 'survey_plan', 'certificate_of_occupancy',
                'vehicle_license', 'proof_of_purchase', 'insurance_certificate',
                'id_card', 'passport', 'utility_bill', 'court_order',
                'affidavit', 'receipt', 'invoice', 'other',
            ])->default('other');
            $table->string('file_path');
            $table->string('mime_type');
            $table->bigInteger('file_size');
            $table->string('disk')->default('local');
            $table->text('ocr_text')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('hash')->nullable();
            $table->boolean('is_watermarked')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
