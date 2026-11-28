<?php

/*
 * TrackPro GPS – Phase 6: subscription plans and company subscriptions.
 *
 *   plans           the price list the Super Admin offers (Starter, Business …)
 *   subscriptions   which plan a company has, from/to which date, with its limits COPIED
 *                   from the plan at that moment (changing a plan later does not change
 *                   what existing customers already bought)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->ulid('uid')->unique();
            $table->string('code', 40)->unique();                 // e.g. business (used in the API)
            $table->string('name', 80);
            $table->string('description', 500)->nullable();
            $table->decimal('price_monthly', 10, 2)->default(0);
            $table->decimal('price_yearly', 10, 2)->nullable();  // NULL = no yearly option
            $table->string('currency', 3)->default('AED');
            $table->unsignedInteger('max_vehicles');
            $table->unsignedInteger('max_users');
            $table->unsignedSmallInteger('history_days')->default(90); // how far back reports can look
            $table->boolean('is_trial')->default(false);
            $table->boolean('is_active')->default(true);           // inactive = cannot be given to new customers
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active');      // active | expired | cancelled | replaced
            $table->string('billing_cycle', 10)->default('monthly'); // monthly | yearly | custom
            $table->date('starts_on');
            $table->date('ends_on');                               // last day the subscription is valid
            $table->unsignedInteger('vehicle_limit');
            $table->unsignedInteger('user_limit');
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('AED');
            $table->string('notes', 1000)->nullable();
            $table->unsignedSmallInteger('last_alert_days')->nullable(); // 14 / 7 / 1: last expiry warning sent
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['status', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
    }
};
