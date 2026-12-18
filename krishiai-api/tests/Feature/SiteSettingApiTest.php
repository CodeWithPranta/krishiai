<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\SettingGroup;
use App\SettingType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteSettingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_settings_are_typed_and_cached(): void
    {
        Storage::fake();
        Storage::disk()->put('site/logo.png', 'logo');

        SiteSetting::factory()->create([
            'group' => SettingGroup::Branding,
            'key' => 'site_name_en',
            'value' => 'KrishiAI',
            'type' => SettingType::Text,
        ]);

        SiteSetting::factory()->create([
            'group' => SettingGroup::Branding,
            'key' => 'logo_url',
            'value' => 'site/logo.png',
            'type' => SettingType::Image,
        ]);

        SiteSetting::factory()->create([
            'group' => SettingGroup::Aeo,
            'key' => 'aeo_faq_items',
            'value' => json_encode([
                ['question_en' => 'What is KrishiAI?', 'answer_en' => 'A crop doctor.'],
            ]),
            'type' => SettingType::Json,
        ]);

        SiteSetting::factory()->create([
            'group' => SettingGroup::General,
            'key' => 'feature_enabled',
            'value' => '1',
            'type' => SettingType::Boolean,
        ]);

        $response = $this->getJson('/api/site-settings')
            ->assertOk()
            ->assertJsonPath('data.site_name_en', 'KrishiAI')
            ->assertJsonPath('data.aeo_faq_items.0.question_en', 'What is KrishiAI?')
            ->assertJsonPath('data.feature_enabled', true);

        $this->assertStringContainsString('site/logo.png', $response->json('data.logo_url'));

        $this->assertTrue(
            Cache::has(SiteSetting::CACHE_KEY),
            'The public settings payload should be cached.',
        );
    }
}
