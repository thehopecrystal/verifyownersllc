<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processed_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 50); // paystack, flutterwave, stripe
            $table->string('event_id');
            $table->string('event')->nullable();
            $table->string('reference')->nullable();
            $table->dateTime('processed_at');
            $table->timestamps();

            $table->unique(['gateway', 'event_id']);
            $table->index(['gateway', 'processed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_webhooks');
    }
};
