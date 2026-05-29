<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['pending', 'active', 'terminated'])->default('pending');
            $table->text('notes')->nullable();
            $table->decimal('commission_rate', 5, 2)->default(5.00); // percentage
            $table->timestamps();

            $table->unique(['agent_id', 'client_id']);
            $table->index(['agent_id', 'status']);
            $table->index(['client_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_clients');
    }
};
