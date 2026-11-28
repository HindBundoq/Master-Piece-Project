<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            // One store per owner (MVP). A user who owns a store cannot be deleted.
            $table->foreignId('owner_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->string('phone', 20);
            $table->string('email', 150);
            $table->string('commercial_register_no', 50)->nullable()->unique();
            $table->text('application_message')->nullable();
            $table->enum('status', ['pending', 'active', 'paused', 'rejected'])->default('pending')->index();
            $table->enum('plan', ['basic', 'premium'])->nullable(); // set by admin on approval
            $table->decimal('commission_rate', 5, 2)->nullable(); // percent
            $table->date('subscription_free_until')->nullable(); // cold start: 6 months free
            $table->string('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
