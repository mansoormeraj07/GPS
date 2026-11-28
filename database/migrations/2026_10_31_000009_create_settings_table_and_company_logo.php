<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Branding (update 2).
 *  - settings: simple key/value list for platform-wide settings (portal name, logo, colour …).
 *  - companies.logo_path: optional logo of a client company (shown to that company's users only).
 * Nothing existing is changed or deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('max_users');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('logo_path');
        });
        Schema::dropIfExists('settings');
    }
};
