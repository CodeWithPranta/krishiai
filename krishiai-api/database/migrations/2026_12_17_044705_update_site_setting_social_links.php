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
        DB::table('site_settings')->whereIn('key', ['facebook_app_id', 'twitter_handle'])->delete();

        $now = now();

        DB::table('site_settings')->insertOrIgnore([
            ['group' => 'social', 'key' => 'facebook_url', 'value' => null, 'type' => 'text', 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'social', 'key' => 'youtube_url', 'value' => null, 'type' => 'text', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('site_settings')->whereIn('key', ['facebook_url', 'youtube_url'])->delete();

        $now = now();

        DB::table('site_settings')->insertOrIgnore([
            ['group' => 'social', 'key' => 'facebook_app_id', 'value' => null, 'type' => 'text', 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'social', 'key' => 'twitter_handle', 'value' => '@krishiai', 'type' => 'text', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
};
