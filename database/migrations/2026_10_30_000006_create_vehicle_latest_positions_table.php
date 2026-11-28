<?php

/*
 * Phase 5: one row per vehicle with its NEWEST GPS point.
 * The live map reads this small table instead of the huge gps_positions table.
 * Kept up to date by App\Gps\PositionIngestor.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_latest_positions', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gps_device_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamp('received_at')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_kmh', 6, 2)->default(0);
            $table->unsignedSmallInteger('heading')->nullable();
            $table->boolean('ignition')->nullable();
            $table->unsignedTinyInteger('satellites')->nullable();
            $table->string('source', 12)->default('device');   // device | simulated

            $table->index('company_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_latest_positions');
    }
};
