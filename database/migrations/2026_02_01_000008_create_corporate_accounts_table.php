<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corporate_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->text('address')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('rc_number')->nullable(); // CAC Registration Certificate Number
            $table->enum('status', ['active', 'suspended'])->default('active');
            $table->unsignedInteger('asset_limit')->default(100);
            $table->unsignedInteger('member_limit')->default(10);
            $table->timestamps();

            $table->index(['owner_id', 'status']);
        });

        Schema::create('corporate_account_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('corporate_account_id')
                ->constrained('corporate_accounts')
                ->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['owner', 'admin', 'member'])->default('member');
            $table->boolean('can_register_assets')->default(true);
            $table->boolean('can_initiate_transfers')->default(false);
            $table->dateTime('joined_at');
            $table->timestamps();

            $table->unique(['corporate_account_id', 'user_id']);
            $table->index(['corporate_account_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corporate_account_members');
        Schema::dropIfExists('corporate_accounts');
    }
};
