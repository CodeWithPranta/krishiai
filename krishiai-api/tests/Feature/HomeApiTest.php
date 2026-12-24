<?php

namespace Tests\Feature;

use App\ListingModeration;
use App\ListingStatus;
use App\Models\District;
use App\Models\Division;
use App\Models\ListingCategory;
use App\Models\MarketplaceListing;
use App\Models\Medicine;
use App\Models\SiteSetting;
use App\Models\Union;
use App\Models\Upazila;
use App\SettingGroup;
use App\SettingType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_endpoint_returns_all_first_screen_data(): void
    {
        SiteSetting::factory()->create([
            'group' => SettingGroup::Branding,
            'key' => 'site_name_en',
            'value' => 'KrishiAI',
            'type' => SettingType::Text,
        ]);

        ListingCategory::query()
            ->where('slug', 'milk_dairy')
            ->firstOrFail()
            ->update([
                'name_en' => 'Milk & dairy',
                'sort_order' => 0,
                'is_active' => true,
            ]);
        ListingCategory::factory()->inactive()->create([
            'slug' => 'hidden_category',
        ]);

        $location = $this->location();

        $featured = MarketplaceListing::factory()->create([
            ...$location,
            'title_en' => 'Featured ducks',
            'is_featured' => true,
            'status' => ListingStatus::Available,
            'moderation_status' => ListingModeration::Approved,
        ]);

        MarketplaceListing::factory()->create([
            ...$location,
            'title_en' => 'Pending ducks',
            'is_featured' => true,
            'moderation_status' => ListingModeration::Pending,
        ]);
        MarketplaceListing::factory()->create([
            ...$location,
            'title_en' => 'Sold ducks',
            'is_featured' => true,
            'status' => ListingStatus::Sold,
        ]);
        MarketplaceListing::factory()->create([
            ...$location,
            'title_en' => 'Regular ducks',
            'is_featured' => false,
        ]);

        $medicine = Medicine::factory()->create([
            'brand_name' => 'Featured spray',
            'is_featured' => true,
        ]);
        Medicine::factory()->create([
            'brand_name' => 'Regular spray',
            'is_featured' => false,
        ]);

        $response = $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonPath('data.settings.site_name_en', 'KrishiAI')
            ->assertJsonPath('data.categories.0.slug', 'milk_dairy')
            ->assertJsonPath('data.listings.0.id', $featured->id)
            ->assertJsonPath('data.listings.0.location.village', $featured->village)
            ->assertJsonPath('data.medicines.0.id', $medicine->id);

        $this->assertNotContains(
            'hidden_category',
            collect($response->json('data.categories'))->pluck('slug')->all(),
        );
        $this->assertCount(1, $response->json('data.listings'));
        $this->assertCount(1, $response->json('data.medicines'));
    }

    public function test_home_endpoint_gzips_json_when_accepted(): void
    {
        SiteSetting::factory()->create([
            'group' => SettingGroup::Branding,
            'key' => 'site_name_en',
            'value' => 'KrishiAI',
            'type' => SettingType::Text,
        ]);

        $response = $this->withHeaders(['Accept-Encoding' => 'gzip'])
            ->get('/api/home')
            ->assertOk()
            ->assertHeader('Content-Encoding', 'gzip');

        $encoded = $response->baseResponse->getContent();
        $decoded = gzdecode($encoded);

        $this->assertIsString($decoded);
        $this->assertStringContainsString('"site_name_en":"KrishiAI"', $decoded);
    }

    /**
     * Build a consistent location hierarchy.
     *
     * @return array{division_id: int, district_id: int, upazila_id: int, union_id: int}
     */
    private function location(): array
    {
        $division = Division::factory()->create();
        $district = District::factory()->create(['division_id' => $division->id]);
        $upazila = Upazila::factory()->create(['district_id' => $district->id]);
        $union = Union::factory()->create(['upazila_id' => $upazila->id]);

        return [
            'division_id' => $division->id,
            'district_id' => $district->id,
            'upazila_id' => $upazila->id,
            'union_id' => $union->id,
        ];
    }
}
