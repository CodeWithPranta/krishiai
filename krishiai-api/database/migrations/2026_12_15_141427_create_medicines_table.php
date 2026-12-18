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
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('brand_name');
            $table->string('generic_name');
            $table->string('company_name');
            $table->string('category');
            $table->text('target_crops');
            $table->text('target_diseases');
            $table->text('dosage_bn');
            $table->text('dosage_en');
            $table->text('application_method_bn')->nullable();
            $table->text('application_method_en')->nullable();
            $table->boolean('is_organic')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
