<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Land properties
        Schema::create('land_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->string('plot_number')->nullable();
            $table->string('survey_plan_number')->nullable();
            $table->string('file_of_return_number')->nullable();
            $table->decimal('size_sqm', 12, 2)->nullable();
            $table->string('size_unit')->default('sqm');
            $table->enum('land_use_type', ['residential', 'commercial', 'agricultural', 'industrial', 'mixed', 'other'])->default('residential');
            $table->enum('title_type', ['c_of_o', 'deed_of_assignment', 'gazette', 'governors_consent', 'customary', 'leasehold', 'other'])->nullable();
            $table->string('title_reference')->nullable();
            $table->text('boundaries')->nullable();
            $table->json('coordinates')->nullable();
            $table->timestamps();
        });

        // Buildings
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->enum('building_type', ['residential', 'commercial', 'industrial', 'warehouse', 'mixed', 'other'])->default('residential');
            $table->integer('floors')->default(1);
            $table->integer('units')->default(1);
            $table->integer('year_built')->nullable();
            $table->string('house_number')->nullable();
            $table->string('street_name')->nullable();
            $table->string('plan_number')->nullable();
            $table->decimal('floor_area_sqm', 10, 2)->nullable();
            $table->enum('occupancy_status', ['owner_occupied', 'tenanted', 'vacant', 'under_construction'])->default('owner_occupied');
            $table->timestamps();
        });

        // Vehicles
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->string('make');
            $table->string('model');
            $table->integer('year');
            $table->string('color');
            $table->string('plate_number')->nullable()->index();
            $table->string('engine_number')->nullable()->index();
            $table->string('vin_number')->nullable()->index();
            $table->string('chassis_number')->nullable();
            $table->enum('vehicle_type', ['car', 'truck', 'motorcycle', 'bus', 'van', 'boat', 'aircraft', 'other'])->default('car');
            $table->string('fuel_type')->nullable();
            $table->string('transmission')->nullable();
            $table->enum('insurance_status', ['valid', 'expired', 'none'])->default('none');
            $table->date('insurance_expiry')->nullable();
            $table->string('insurance_company')->nullable();
            $table->string('insurance_policy_number')->nullable();
            $table->boolean('is_stolen')->default(false);
            $table->timestamp('stolen_reported_at')->nullable();
            $table->date('roadworthy_until')->nullable();
            $table->integer('mileage')->nullable();
            $table->timestamps();
        });

        // Electronics
        Schema::create('electronics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->enum('device_type', ['smartphone', 'laptop', 'tablet', 'desktop', 'tv', 'camera', 'generator', 'appliance', 'other'])->default('smartphone');
            $table->string('brand');
            $table->string('model');
            $table->string('serial_number')->nullable()->index();
            $table->string('imei')->nullable()->index();
            $table->string('imei2')->nullable();
            $table->string('color')->nullable();
            $table->string('storage_capacity')->nullable();
            $table->string('ram')->nullable();
            $table->boolean('is_stolen')->default(false);
            $table->timestamp('stolen_reported_at')->nullable();
            $table->date('purchase_date')->nullable();
            $table->date('warranty_expiry')->nullable();
            $table->string('purchase_receipt_path')->nullable();
            $table->decimal('purchase_price', 12, 2)->nullable();
            $table->string('purchase_currency')->default('NGN');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('electronics');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('buildings');
        Schema::dropIfExists('land_properties');
    }
};
