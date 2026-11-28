<?php

/*
 * TrackPro GPS – REPLACES Laravel's default users migration.
 * Creates: companies (must exist before users), users, password_reset_tokens, sessions.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->ulid('uid')->unique();                 // public ID used in URLs and the API
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status', 20)->default('trial'); // trial | active | past_due | suspended | cancelled
            $table->string('timezone', 64)->default('Asia/Dubai');
            $table->string('country', 2)->default('AE');
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 32)->nullable();
            $table->unsignedInteger('max_vehicles')->default(3);
            $table->unsignedInteger('max_users')->default(2);
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->ulid('uid')->unique();
            $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete(); // NULL = Super Admin
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 32)->nullable();
            $table->string('role', 20);                    // super_admin | company_admin | operator | viewer
            $table->boolean('is_active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');                    // bcrypt hash, never plain text
            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['company_id', 'role']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('companies');
    }
};
