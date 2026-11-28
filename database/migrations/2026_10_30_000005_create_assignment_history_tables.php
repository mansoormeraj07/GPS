<?php

/*
 * Phase 4: history tables (who had which device / driver, and when) and the
 * log of GPS messages that were refused.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every lend / install / removal of a GPS device
        Schema::create('device_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gps_device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete(); // NULL = lent, not installed
            $table->timestamp('assigned_at');
            $table->timestamp('unassigned_at')->nullable();   // NULL = still current
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();

            $table->index(['gps_device_id', 'assigned_at']);
            $table->index(['company_id', 'assigned_at']);
        });

        // Which driver drove which vehicle, and when
        Schema::create('vehicle_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('unassigned_at')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['company_id', 'vehicle_id', 'assigned_at']);
            $table->index(['company_id', 'driver_id', 'assigned_at']);
        });

        // GPS messages that could not be stored (unknown IMEI, device in stock, bad values). Kept 7 days.
        Schema::create('ingest_rejections', function (Blueprint $table) {
            $table->id();
            $table->string('imei', 20)->nullable();
            $table->string('protocol', 32)->nullable();
            $table->string('reason', 40);
            $table->json('payload')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('received_at');

            $table->index('received_at');
            $table->index('imei');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingest_rejections');
        Schema::dropIfExists('vehicle_assignments');
        Schema::dropIfExists('device_assignments');
    }
};
