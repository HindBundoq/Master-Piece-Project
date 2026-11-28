<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per AI request + response (Gift Advisor, Wishlist Builder, ...).
     * "understood" + "feedback" follow the human-AI guidelines (Amershi et al.).
     */
    public function up(): void
    {
        Schema::create('ai_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null = guest
            $table->enum('tool', ['gift_advisor', 'wishlist_builder', 'message_writer', 'help_assistant']);
            $table->text('user_input');
            $table->json('understood')->nullable(); // person, occasion, budget
            $table->text('response');
            $table->json('suggested_product_ids')->nullable();
            $table->enum('feedback', ['helpful', 'not_helpful'])->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_interactions');
    }
};
