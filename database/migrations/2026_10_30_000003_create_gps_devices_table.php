<?php

/*
 * Phase 4: also creates `device_models` (catalogue of supported trackers) and
 * `sim_cards`, which gps_devices points to.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catalogue: brand + model + which protocol it speaks (see config/gps_protocols.php)
        Schema::create('device_models', function (Blueprint $table) {
            $table->id();
            $table->string('brand', 64);
            $table->string('model', 64);
            $table->string('protocol', 32);                    // key in config/gps_protocols.php, e.g. teltonika, gt06, osmand
            $table->unsignedSmallInteger('report_interval_s')->default(30); // how often it normally reports while moving
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['brand', 'model']);
        });

        // SIM cards owned by the platform
        Schema::create('sim_cards', function (Blueprint $table) {
            $table->id();
            $table->ulid('uid')->unique();
            $table->string('phone_number', 32)->unique();     // the "SIM number" (MSISDN), e.g. +971501234567
            $table->string('iccid', 22)->nullable()->unique(); // the number printed on the SIM card
            $table->string('provider', 64)->nullable();        // e.g. Etisalat (e&), du
            $table->string('apn', 100)->nullable();
            $table->string('apn_username', 100)->nullable();
            $table->text('apn_password')->nullable();          // encrypted
            $table->string('status', 20)->default('active');   // active | suspended | cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('gps_devices', function (Blueprint $table) {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete(); // NULL = in stock
            $table->foreignId('vehicle_id')->nullable()->unique()->constrained()->nullOnDelete(); // one device per vehicle
            $table->foreignId('device_model_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sim_card_id')->nullable()->unique()->constrained()->nullOnDelete(); // one SIM per device
            $table->string('imei', 20)->unique();
            $table->string('model', 64)->nullable();          // free text, kept for older records
            $table->string('protocol', 32)->nullable();       // copied from the device model
            $table->string('status', 20)->default('in_stock'); // in_stock | assigned | installed | faulty | retired
            $table->boolean('is_simulated')->default(false);
            $table->string('ingest_token_hash', 64)->nullable()->unique(); // SHA-256 of the device's secret token
            $table->text('device_password')->nullable();       // encrypted
            $table->string('firmware', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_seen_at')->nullable();     // last time ANY message arrived
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gps_devices');
        Schema::dropIfExists('sim_cards');
        Schema::dropIfExists('device_models');
    }
};
