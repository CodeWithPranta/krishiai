<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('listing_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_en');
            $table->string('name_bn');
            $table->string('emoji', 16)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();

        // Preserve every category that existing listings already use.
        DB::table('listing_categories')->insert([
            ['slug' => 'poultry_livestock', 'name_en' => 'Poultry & livestock', 'name_bn' => 'হাঁস-মুরগি ও গবাদি পশু', 'emoji' => '🦆', 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'fish_shrimp', 'name_en' => 'Fish & shrimp', 'name_bn' => 'মাছ ও চিংড়ি', 'emoji' => '🦐', 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'molasses_sap', 'name_en' => 'Molasses & date sap', 'name_bn' => 'গুড় ও খেজুর রস', 'emoji' => '🍯', 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'jute_rope_craft', 'name_en' => 'Jute, rope & craft', 'name_bn' => 'পাট, দড়ি ও কারুশিল্প', 'emoji' => '🧵', 'sort_order' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'crops_vegetables', 'name_en' => 'Crops & vegetables', 'name_bn' => 'ফসল ও সবজি', 'emoji' => '🥬', 'sort_order' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'seeds_saplings', 'name_en' => 'Seeds & saplings', 'name_bn' => 'বীজ ও চারা', 'emoji' => '🌱', 'sort_order' => 6, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'other', 'name_en' => 'Other', 'name_bn' => 'অন্যান্য', 'emoji' => '📦', 'sort_order' => 7, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listing_categories');
    }
};
