<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ledger for reward points and store credit.
     * Balance = SUM(amount) for a user and a kind. Rows are never updated.
     */
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('kind', ['points', 'credit']);
            $table->decimal('amount', 10, 3); // + added / - used
            $table->enum('reason', ['earned', 'redeemed', 'unfunded_contribution', 'spent', 'refund', 'adjusted']);
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contribution_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
