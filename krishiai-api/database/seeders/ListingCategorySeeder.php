<?php

namespace Database\Seeders;

use App\Models\ListingCategory;
use Illuminate\Database\Seeder;

class ListingCategorySeeder extends Seeder
{
    /**
     * Seed the default marketplace categories without overwriting admin edits.
     */
    public function run(): void
    {
        $categories = [
            ['poultry_livestock', 'Poultry & livestock', 'হাঁস-মুরগি ও গবাদি পশু', '🦆', 1],
            ['fish_shrimp', 'Fish & shrimp', 'মাছ ও চিংড়ি', '🦐', 2],
            ['molasses_sap', 'Molasses & date sap', 'গুড় ও খেজুর রস', '🍯', 3],
            ['jute_rope_craft', 'Jute, rope & craft', 'পাট, দড়ি ও কারুশিল্প', '🧵', 4],
            ['crops_vegetables', 'Crops & vegetables', 'ফসল ও সবজি', '🥬', 5],
            ['seeds_saplings', 'Seeds & saplings', 'বীজ ও চারা', '🌱', 6],
            ['milk_dairy', 'Milk & dairy', 'দুধ ও দুগ্ধজাত পণ্য', '🥛', 7],
            ['other', 'Other', 'অন্যান্য', '📦', 8],
        ];

        foreach ($categories as [$slug, $nameEn, $nameBn, $emoji, $sortOrder]) {
            ListingCategory::updateOrCreate(
                ['slug' => $slug],
                [
                    'name_en' => $nameEn,
                    'name_bn' => $nameBn,
                    'emoji' => $emoji,
                    'sort_order' => $sortOrder,
                    'is_active' => true,
                ],
            );
        }
    }
}
