<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Group gifting ("nuqoot"): each row is one person's share of a wishlist item.
     */
    public function up(): void
    {
        Schema::create('contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wishlist_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('contributor_id')->nullable()->constrained('users')->nullOnDelete(); // null = guest
            $table->string('guest_name', 100)->nullable();
            $table->string('guest_email', 150)->nullable();
            $table->decimal('amount', 10, 3);
            $table->string('message', 500)->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->string('payment_reference', 100)->nullable(); // sandbox payment id
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded', 'converted_to_credit'])->default('pending');
            $table->string('thank_you_message', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contributions');
    }
};
