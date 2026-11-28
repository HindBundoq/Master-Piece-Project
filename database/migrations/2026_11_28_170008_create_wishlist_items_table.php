<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One wishlist per user (MVP): items belong to the user directly.
     * Max 30 items per user is validated in Laravel, not in the database.
     */
    public function up(): void
    {
        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_occasion_id')->nullable()->constrained()->nullOnDelete();
            $table->string('wrapping_key', 30)->nullable(); // key from config/togift.php
            $table->string('note')->nullable();
            $table->boolean('is_most_wanted')->default(false);
            $table->decimal('goal_amount', 10, 3)->nullable(); // price + wrapping + delivery (once)
            $table->timestamp('funding_ends_at')->nullable();
            $table->enum('status', ['open', 'funded', 'purchased', 'removed'])->default('open');
            $table->timestamps();

            $table->unique(['user_id', 'product_id']); // same product only once per wishlist
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
    }
};
