<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        DB::table('site_settings')->where('key', 'meta_title_en')->update([
            'value' => 'Solve Crop Problems with AI. Buy & Sell Rural Products Directly.',
            'updated_at' => $now,
        ]);

        DB::table('site_settings')->where('key', 'meta_title_bn')->update([
            'value' => 'এআই-এর মাধ্যমে ফসলের সমাধান নিন। গ্রামীণ পণ্য কিনুন ও বিক্রি করুন সরাসরি।',
            'updated_at' => $now,
        ]);

        Cache::forget('site-settings');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $now = now();

        DB::table('site_settings')->where('key', 'meta_title_en')->update([
            'value' => 'KrishiAI – AI Crop Doctor & Digital Haat for Bangladeshi Farmers',
            'updated_at' => $now,
        ]);

        DB::table('site_settings')->where('key', 'meta_title_bn')->update([
            'value' => 'কৃষিএআই – কৃষকের এআই ফসল ডাক্তার ও ডিজিটাল হাট',
            'updated_at' => $now,
        ]);

        Cache::forget('site-settings');
    }
};
