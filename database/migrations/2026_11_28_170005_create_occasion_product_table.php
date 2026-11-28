<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivot table (many-to-many): a product fits many occasions,
     * an occasion has many products. Powers "Shop by occasion".
     */
    public function up(): void
    {
        Schema::create('occasion_product', function (Blueprint $table) {
            $table->foreignId('occasion_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            $table->primary(['occasion_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occasion_product');
    }
};
