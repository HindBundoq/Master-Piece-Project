<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_occasions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('occasion_id')->constrained()->restrictOnDelete();
            $table->string('title', 150); // e.g. "My 25th birthday"
            $table->date('occasion_date');
            $table->boolean('is_yearly')->default(false);
            $table->timestamps();

            // "Coming up for people you follow"
            $table->index(['user_id', 'occasion_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_occasions');
    }
};
