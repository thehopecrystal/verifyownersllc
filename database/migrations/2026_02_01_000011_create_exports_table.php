<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('export_type'); // e.g. 'assets', 'payments', 'kyc_documents'
            $table->json('filters')->nullable(); // applied query filters at export time
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->string('file_path')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('expires_at')->nullable(); // when the file will be purged
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'expires_at']); // useful for cleanup jobs
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exports');
    }
};
