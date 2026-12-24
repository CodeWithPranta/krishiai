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
        Schema::create('farmer_crop_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_crop_id')->constrained()->cascadeOnDelete();
            $table->date('expense_date');
            $table->string('category', 30);
            $table->string('item_name');
            $table->decimal('cost', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['farmer_crop_id', 'expense_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farmer_crop_expenses');
    }
};
