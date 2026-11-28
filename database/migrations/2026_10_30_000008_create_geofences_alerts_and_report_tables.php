<?php

/*
 * TrackPro GPS – Phase 6: geofences, alerts and report summaries.
 *
 *   geofences                 areas drawn by a company (circle or polygon)
 *   geofence_vehicle_states   is vehicle X inside geofence Y right now? (to detect entry / exit)
 *   alerts                    every notification: geofence entry/exit, offline, subscription expiry
 *   vehicle_day_summaries     cached daily totals per vehicle (distance, driving time …),
 *                             so monthly reports do not re-read every GPS point
 *
 * Plus: vehicle_latest_positions.offline_alerted_at (one "offline" alert per outage).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geofences', function (Blueprint $table) {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('type', 10);                            // circle | polygon
            $table->decimal('center_lat', 10, 7)->nullable();      // circle only
            $table->decimal('center_lng', 10, 7)->nullable();
            $table->unsignedInteger('radius_m')->nullable();
            $table->json('polygon')->nullable();                    // polygon only: [[lat, lng], ...]
            // Bounding box: a quick "could it be inside?" test before the exact one
            $table->decimal('min_lat', 10, 7);
            $table->decimal('max_lat', 10, 7);
            $table->decimal('min_lng', 10, 7);
            $table->decimal('max_lng', 10, 7);
            $table->string('color', 7)->default('#2f7bff');
            $table->boolean('alert_on_enter')->default(true);
            $table->boolean('alert_on_exit')->default(true);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
        });

        Schema::create('geofence_vehicle_states', function (Blueprint $table) {
            $table->foreignId('geofence_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->boolean('inside');
            $table->timestamp('changed_at');                        // GPS time of the last entry/exit
            $table->timestamp('checked_at');                        // GPS time of the last point checked

            $table->primary(['geofence_id', 'vehicle_id']);
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('geofence_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40);                             // see app/Enums/AlertType.php
            $table->string('severity', 10)->default('info');        // info | warning | critical
            $table->string('title', 190);
            $table->string('message', 1000)->nullable();
            $table->json('data')->nullable();                       // lat/lng, names … (kept even if things are deleted)
            $table->string('source', 12);                           // device | simulated | system
            $table->timestamp('occurred_at');
            $table->timestamp('read_at')->nullable();
            $table->foreignId('read_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['company_id', 'occurred_at']);
            $table->index(['company_id', 'read_at']);
            $table->index(['company_id', 'type']);
        });

        Schema::create('vehicle_day_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('day');                                    // in the company's time zone
            $table->string('timezone', 64);
            $table->unsignedSmallInteger('speed_limit_kmh');        // limit used for the overspeed numbers
            $table->decimal('distance_km', 10, 2)->default(0);
            $table->unsignedInteger('driving_s')->default(0);
            $table->unsignedInteger('idle_s')->default(0);
            $table->unsignedSmallInteger('trips')->default(0);
            $table->decimal('max_speed_kmh', 6, 1)->default(0);
            $table->unsignedSmallInteger('overspeed_count')->default(0);
            $table->unsignedInteger('overspeed_s')->default(0);
            $table->timestamp('first_move_at')->nullable();
            $table->timestamp('last_move_at')->nullable();
            $table->unsignedInteger('points')->default(0);
            $table->string('source', 12)->default('device');        // device | simulated | mixed | none
            $table->boolean('is_final')->default(false);            // false = day not finished yet, recompute later
            $table->timestamp('computed_at');

            $table->unique(['vehicle_id', 'day']);
            $table->index(['company_id', 'day']);
        });

        Schema::table('vehicle_latest_positions', function (Blueprint $table) {
            $table->timestamp('offline_alerted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_latest_positions', function (Blueprint $table) {
            $table->dropColumn('offline_alerted_at');
        });
        Schema::dropIfExists('vehicle_day_summaries');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('geofence_vehicle_states');
        Schema::dropIfExists('geofences');
    }
};
