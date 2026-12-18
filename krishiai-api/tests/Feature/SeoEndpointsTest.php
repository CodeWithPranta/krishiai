<?php

namespace Tests\Feature;

use App\ListingStatus;
use App\Models\MarketplaceListing;
use App\Models\Medicine;
use App\Models\SiteSetting;
use App\SettingGroup;
use App\SettingType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_llms_txt_includes_platform_summary_listings_medicines_and_faqs(): void
    {
        $this->settings();

        $listing = MarketplaceListing::factory()->create([
            'title_en' => 'Deshi ducks',
            'status' => ListingStatus::Available,
        ]);

        $medicine = Medicine::factory()->create([
            'brand_name' => 'Score 250 EC',
            'company_name' => 'Syngenta',
        ]);

        $response = $this->get('/llms.txt');

        $response->assertOk()
            ->assertHeader('content-type', 'text/plain; charset=UTF-8')
            ->assertSee('KrishiAI is a free crop doctor', false)
            ->assertSee('Deshi ducks', false)
            ->assertSee('Score 250 EC', false)
            ->assertSee('Q: What is KrishiAI?', false)
            ->assertSee('/listings/'.$listing->slug, false)
            ->assertSee('/medicines/'.$medicine->slug, false);
    }

    public function test_sitemap_includes_active_listings_and_medicines(): void
    {
        $this->settings();

        $listing = MarketplaceListing::factory()->create(['status' => ListingStatus::Available]);
        $soldListing = MarketplaceListing::factory()->create(['status' => ListingStatus::Sold]);
        $medicine = Medicine::factory()->create();

        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('content-type', 'application/xml; charset=UTF-8')
            ->assertSee('https://krishiai.site/listings/'.$listing->slug, false)
            ->assertSee('https://krishiai.site/medicines/'.$medicine->slug, false)
            ->assertDontSee('https://krishiai.site/listings/'.$soldListing->slug, false);
    }

    private function settings(): void
    {
        SiteSetting::factory()->create([
            'group' => SettingGroup::Seo,
            'key' => 'canonical_base_url',
            'value' => 'https://krishiai.site',
            'type' => SettingType::Text,
        ]);

        SiteSetting::factory()->create([
            'group' => SettingGroup::Branding,
            'key' => 'site_name_en',
            'value' => 'KrishiAI',
            'type' => SettingType::Text,
        ]);

        SiteSetting::factory()->create([
            'group' => SettingGroup::Aeo,
            'key' => 'llms_txt_intro_en',
            'value' => 'KrishiAI is a free crop doctor and digital marketplace for Bangladeshi farmers.',
            'type' => SettingType::Textarea,
        ]);

        SiteSetting::factory()->create([
            'group' => SettingGroup::Aeo,
            'key' => 'aeo_faq_items',
            'value' => json_encode([
                [
                    'question_en' => 'What is KrishiAI?',
                    'answer_en' => 'A free crop doctor and marketplace.',
                ],
            ]),
            'type' => SettingType::Json,
        ]);
    }
}
