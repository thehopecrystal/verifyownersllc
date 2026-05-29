<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_threads', function (Blueprint $table) {
            $table->id();
            $table->string('subject');
            // Polymorphic relation — allows threads to be attached to any model
            // (e.g. asset, transfer_request) or to stand alone (null)
            $table->string('threadable_type')->nullable();
            $table->unsignedBigInteger('threadable_id')->nullable();
            $table->dateTime('last_message_at')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->index(['threadable_type', 'threadable_id'], 'threads_threadable_idx');
        });

        Schema::create('message_thread_participants', function (Blueprint $table) {
            $table->foreignId('thread_id')->constrained('message_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('last_read_at')->nullable();

            $table->primary(['thread_id', 'user_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('message_threads')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_system')->default(false); // true for automated/system messages
            $table->dateTime('read_at')->nullable();
            $table->timestamps();

            $table->index(['thread_id', 'sender_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('message_thread_participants');
        Schema::dropIfExists('message_threads');
    }
};
