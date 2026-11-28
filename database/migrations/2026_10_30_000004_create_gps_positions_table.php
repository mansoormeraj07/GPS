<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gps_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete(); // frozen at the moment of recording
            $table->foreignId('gps_device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('recorded_at');                 // time measured by the device (UTC)
            $table->timestamp('received_at')->nullable();     // time it reached TrackPro (UTC)
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_kmh', 6, 2)->default(0);
            $table->unsignedSmallInteger('heading')->nullable();
            $table->smallInteger('altitude_m')->nullable();
            $table->unsignedTinyInteger('satellites')->nullable();
            $table->boolean('ignition')->nullable();
            $table->string('source', 12)->default('device');  // device | simulated
            $table->json('extra')->nullable();

            $table->unique(['gps_device_id', 'recorded_at']);           // no duplicate points
            $table->index(['company_id', 'vehicle_id', 'recorded_at']); // "this vehicle between these times"
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gps_positions');
    }
};
