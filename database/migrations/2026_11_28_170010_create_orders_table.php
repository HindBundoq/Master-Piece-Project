<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One order = one store = one product (no cart in MVP).
     * Product, price and address are snapshots: they never change after the order.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 20)->unique(); // e.g. TG-2026-000123
            $table->enum('type', ['direct', 'wishlist_full', 'group_gift']);

            // What was ordered (snapshot)
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name', 200);
            $table->decimal('unit_price', 10, 3);
            $table->unsignedSmallInteger('quantity')->default(1);

            // Who bought it
            $table->foreignId('buyer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('guest_name', 100)->nullable();
            $table->string('guest_email', 150)->nullable();
            $table->foreignId('wishlist_item_id')->nullable()->unique()->constrained()->nullOnDelete();

            // Who receives it (snapshot)
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_name', 100);
            $table->string('recipient_phone', 20);
            $table->enum('delivery_zone', ['inside_amman', 'outside_amman']);
            $table->string('address_area', 100)->nullable();
            $table->string('address_details')->nullable(); // can be hospital + room
            $table->boolean('courier_contacts_recipient')->default(false);

            // The gift
            $table->string('wrapping_name', 100)->nullable();
            $table->string('gift_message', 500)->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->string('thank_you_message', 500)->nullable();

            // Money (JOD, 3 decimals)
            $table->decimal('subtotal', 10, 3);
            $table->decimal('wrapping_fee', 10, 3)->default(0);
            $table->decimal('delivery_fee', 10, 3)->default(0);
            $table->decimal('points_discount', 10, 3)->default(0);
            $table->decimal('credit_used', 10, 3)->default(0);
            $table->decimal('total', 10, 3);

            // Payment (null for group_gift: paid by contributions)
            $table->enum('payment_status', ['pending', 'succeeded', 'failed', 'refunded'])->nullable();
            $table->string('payment_reference', 100)->nullable();

            // Status + timeline for order tracking
            $table->enum('status', ['paid', 'preparing', 'handed_to_delivery', 'delivered', 'cancelled'])->default('paid');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('handed_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
