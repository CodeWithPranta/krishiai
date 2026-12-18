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
        Schema::create('ai_response_caches', function (Blueprint $table) {
            $table->id();
            $table->string('question_hash')->unique();
            $table->text('normalized_question');
            $table->string('language');
            $table->longText('cached_reply');
            $table->json('medicine_ids')->nullable();
            $table->unsignedInteger('hit_count')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_response_caches');
    }
};
