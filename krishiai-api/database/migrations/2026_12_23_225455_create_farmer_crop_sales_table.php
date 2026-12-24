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
        Schema::create('farmer_crop_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_crop_id')->constrained()->cascadeOnDelete();
            $table->date('sale_date');
            $table->decimal('amount', 12, 2);
            $table->decimal('quantity', 12, 2)->nullable();
            $table->string('unit', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['farmer_crop_id', 'sale_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farmer_crop_sales');
    }
};
