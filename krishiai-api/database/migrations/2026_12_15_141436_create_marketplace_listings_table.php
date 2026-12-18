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
        Schema::create('marketplace_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title_bn');
            $table->string('title_en')->nullable();
            $table->string('category');
            $table->text('description_bn')->nullable();
            $table->text('description_en')->nullable();
            $table->decimal('expected_price', 10, 2);
            $table->string('unit');
            $table->boolean('is_negotiable')->default(true);
            $table->decimal('available_quantity', 10, 2)->nullable();
            $table->json('images')->nullable();

            // Location columns are nullable so `nullOnDelete` can strip the
            // location when a lookup row is removed; publishing still requires
            // the full 5-tier hierarchy at the application layer.
            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('upazila_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('union_id')->nullable()->constrained()->nullOnDelete();
            $table->string('village')->nullable()->index();

            $table->string('contact_phone');
            $table->string('whatsapp_number')->nullable();
            $table->string('status')->default('available');
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();

            // Named explicitly: the default Laravel name exceeds MySQL's
            // 64-character identifier limit.
            $table->index(
                ['status', 'category', 'division_id', 'district_id', 'upazila_id', 'union_id'],
                'listings_status_category_location_index',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketplace_listings');
    }
};
