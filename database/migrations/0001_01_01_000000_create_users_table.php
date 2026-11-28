<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 50);
            $table->string('last_name', 50);
            $table->string('username', 50)->unique();
            $table->string('email', 150)->unique();
            $table->string('phone', 20)->nullable(); // stored as E.164, e.g. +962791234567
            $table->enum('role', ['user', 'store_owner', 'admin'])->default('user');
            $table->string('avatar')->nullable();
            $table->string('bio')->nullable();
            $table->enum('wishlist_visibility', ['public', 'friends', 'private'])->default('public');
            $table->boolean('allow_anonymous_gifts')->default(true);
            $table->enum('address_zone', ['inside_amman', 'outside_amman'])->nullable();
            $table->string('address_area', 100)->nullable();
            $table->string('address_details')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
