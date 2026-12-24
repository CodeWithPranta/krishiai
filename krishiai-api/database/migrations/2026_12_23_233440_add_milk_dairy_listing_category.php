<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        $exists = DB::table('listing_categories')->where('slug', 'milk_dairy')->exists();

        if (! $exists) {
            DB::table('listing_categories')->insert([
                'slug' => 'milk_dairy',
                'name_en' => 'Milk & dairy',
                'name_bn' => 'দুধ ও দুগ্ধজাত পণ্য',
                'emoji' => '🥛',
                'sort_order' => 7,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('listing_categories')
            ->where('slug', 'other')
            ->where('sort_order', '<', 8)
            ->update(['sort_order' => 8, 'updated_at' => $now]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('listing_categories')->where('slug', 'milk_dairy')->delete();

        DB::table('listing_categories')
            ->where('slug', 'other')
            ->where('sort_order', 8)
            ->update(['sort_order' => 7, 'updated_at' => now()]);
    }
};
