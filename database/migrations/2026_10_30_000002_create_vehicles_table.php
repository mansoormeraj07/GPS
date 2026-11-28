<?php

/*
 * Phase 4: also creates the `drivers` table (it must exist before vehicles,
 * because vehicles.current_driver_id points to it).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('license_no', 50)->nullable();
            $table->date('license_expiry')->nullable();
            $table->string('status', 20)->default('active');   // active | inactive
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'license_no']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('registration_no', 32);
            $table->string('name')->nullable();
            $table->string('make', 64)->nullable();
            $table->string('model', 64)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('type', 20)->default('car');      // car | van | truck | bus | bike | other
            $table->string('status', 20)->default('active');   // active | inactive | maintenance
            $table->unsignedSmallInteger('speed_limit_kmh')->nullable();
            $table->foreignId('current_driver_id')->nullable()->unique()->constrained('drivers')->nullOnDelete(); // one driver drives one vehicle at a time
            $table->timestamps();
            $table->softDeletes();

            // The same plate may exist in two companies, but only once per company
            $table->unique(['company_id', 'registration_no']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('drivers');
    }
};
