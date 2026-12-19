<?php

namespace Tests\Feature;

use App\ChatSender;
use App\ListingStatus;
use App\MedicineCategory;
use App\Models\AiResponseCache;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\MarketplaceListing;
use App\Models\Medicine;
use App\Models\SiteSetting;
use App\Models\User;
use App\SettingGroup;
use App\SettingType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_users_cannot_access_admin_endpoints(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/stats')
            ->assertForbidden();
    }

    public function test_admins_can_read_dashboard_stats(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->verifiedSeller()->create();
        MarketplaceListing::factory()->create([
            'user_id' => $seller->id,
            'status' => ListingStatus::Available,
        ]);
        Medicine::factory()->count(2)->create();
        $session = ChatSession::factory()->create(['user_id' => $seller->id]);
        ChatMessage::factory()->create([
            'chat_session_id' => $session->id,
            'sender' => ChatSender::Ai,
            'is_organic_fallback' => true,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/stats')
            ->assertOk()
            ->assertJsonPath('data.users', 2)
            ->assertJsonPath('data.verified_sellers', 1)
            ->assertJsonPath('data.active_listings', 1)
            ->assertJsonPath('data.medicines', 2)
            ->assertJsonPath('data.organic_fallback_answers', 1);
    }

    public function test_admins_can_create_update_and_delete_medicines(): void
    {
        $admin = User::factory()->admin()->create();

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/medicines', $this->medicinePayload())
            ->assertCreated()
            ->assertJsonPath('data.brand_name', 'Score 250 EC');

        $medicineId = $created->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/medicines/'.$medicineId, $this->medicinePayload([
                'brand_name' => 'Score 250 EC (New Pack)',
                'is_featured' => true,
            ]))
            ->assertOk()
            ->assertJsonPath('data.brand_name', 'Score 250 EC (New Pack)')
            ->assertJsonPath('data.is_featured', true);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/admin/medicines/'.$medicineId)
            ->assertNoContent();

        $this->assertDatabaseMissing('medicines', ['id' => $medicineId]);
    }

    public function test_admins_can_create_a_seed_product_with_seed_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/medicines', $this->medicinePayload([
                'brand_name' => 'রোপণ হাইব্রিড মরিচ',
                'generic_name' => 'হাইব্রিড মরিচ বীজ',
                'variety' => 'হাইব্রিড মরিচ',
                'company_name' => 'Square',
                'origin' => 'ভারত',
                'category' => MedicineCategory::Seed->value,
                'target_crops' => 'মরিচ (Chilli)',
                'target_diseases' => 'রোগমুক্ত প্রত্যয়িত বীজ',
                'features_bn' => 'ফল ৭-৮ সে.মি.; ৬০-৬৫ দিনে ফসল।',
                'features_en' => 'Fruit 7-8 cm; harvest in 60-65 days.',
            ]))
            ->assertCreated()
            ->assertJsonPath('data.category', MedicineCategory::Seed->value)
            ->assertJsonPath('data.variety', 'হাইব্রিড মরিচ')
            ->assertJsonPath('data.origin', 'ভারত')
            ->assertJsonPath('data.features_en', 'Fruit 7-8 cm; harvest in 60-65 days.');

        $this->assertDatabaseHas('medicines', [
            'brand_name' => 'রোপণ হাইব্রিড মরিচ',
            'category' => MedicineCategory::Seed->value,
        ]);
    }

    public function test_admins_can_import_medicines_from_csv(): void
    {
        $admin = User::factory()->admin()->create();

        $csv = <<<'CSV'
brand_name,generic_name,company_name,category,target_crops,target_diseases,dosage_bn,dosage_en,application_method_bn,application_method_en,is_organic,is_featured
Imported Brand,Imported Generic,ACI,insecticide,Rice,Stem borer,১ মিলি,1 ml,,,0,0
CSV;

        $this->actingAs($admin, 'sanctum')
            ->post('/api/admin/medicines/import-csv', [
                'file' => UploadedFile::fake()->createWithContent('medicines.csv', $csv),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.imported', 1)
            ->assertJsonPath('data.error_count', 0);

        $this->assertDatabaseHas('medicines', [
            'brand_name' => 'Imported Brand',
            'company_name' => 'ACI',
        ]);
    }

    public function test_admins_can_feature_listings_and_verify_sellers(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();
        $listing = MarketplaceListing::factory()->create([
            'user_id' => $seller->id,
            'is_featured' => false,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/listings/'.$listing->id.'/toggle-featured')
            ->assertOk()
            ->assertJsonPath('data.is_featured', true);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/users/'.$seller->id.'/verify-seller')
            ->assertOk()
            ->assertJsonPath('data.is_verified_seller', true);

        $this->assertDatabaseHas('marketplace_listings', ['id' => $listing->id, 'is_featured' => true]);
        $this->assertDatabaseHas('users', ['id' => $seller->id, 'is_verified_seller' => true]);
    }

    public function test_admins_can_list_and_clear_ai_cache_entries(): void
    {
        $admin = User::factory()->admin()->create();
        $cache = AiResponseCache::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/ai-caches')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $cache->id);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/admin/ai-caches/'.$cache->id)
            ->assertNoContent();

        $this->assertModelMissing($cache);
    }

    public function test_settings_updates_flush_the_public_cache(): void
    {
        $admin = User::factory()->admin()->create();

        SiteSetting::factory()->create([
            'group' => SettingGroup::Seo,
            'key' => 'meta_title_en',
            'value' => 'Old title',
            'type' => SettingType::Text,
        ]);

        $this->getJson('/api/site-settings')
            ->assertOk()
            ->assertJsonPath('data.meta_title_en', 'Old title');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/settings', [
                'settings' => [
                    'meta_title_en' => 'New title',
                ],
            ])
            ->assertOk()
            ->assertJsonFragment(['key' => 'meta_title_en', 'value' => 'New title']);

        $this->getJson('/api/site-settings')
            ->assertOk()
            ->assertJsonPath('data.meta_title_en', 'New title');
    }

    public function test_admins_can_update_social_media_links(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/settings', [
                'settings' => [
                    'facebook_url' => 'https://facebook.com/krishiai',
                    'youtube_url' => 'https://youtube.com/@krishiai',
                ],
            ])
            ->assertOk()
            ->assertJsonFragment(['key' => 'facebook_url', 'value' => 'https://facebook.com/krishiai'])
            ->assertJsonFragment(['key' => 'youtube_url', 'value' => 'https://youtube.com/@krishiai']);

        $this->getJson('/api/site-settings')
            ->assertOk()
            ->assertJsonPath('data.facebook_url', 'https://facebook.com/krishiai')
            ->assertJsonPath('data.youtube_url', 'https://youtube.com/@krishiai');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/settings', [
                'settings' => [
                    'facebook_url' => 'not-a-url',
                    'youtube_url' => 'ftp://youtube.com/@krishiai',
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['settings.facebook_url', 'settings.youtube_url']);
    }

    public function test_admins_can_upload_branding_images(): void
    {
        Storage::fake();

        $admin = User::factory()->admin()->create();

        SiteSetting::factory()->create([
            'group' => SettingGroup::Branding,
            'key' => 'logo_url',
            'value' => null,
            'type' => SettingType::Image,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->post('/api/admin/settings', [
                'logo' => UploadedFile::fake()->image('logo.png', 200, 80),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $setting = SiteSetting::query()->where('key', 'logo_url')->firstOrFail();

        $this->assertNotNull($setting->value);
        Storage::disk()->assertExists($setting->value);

        $this->getJson('/api/site-settings')
            ->assertOk()
            ->assertJsonPath('data.logo_url', fn (string $url): bool => str_contains($url, $setting->value));
    }

    public function test_storage_cleanup_deletes_only_unreferenced_images(): void
    {
        Storage::fake();

        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create();

        MarketplaceListing::factory()->create([
            'user_id' => $seller->id,
            'images' => ['listings/kept.jpg'],
        ]);

        ChatMessage::factory()->create(['image_path' => 'chat/kept.jpg']);

        Storage::disk()->put('listings/kept.jpg', 'keep');
        Storage::disk()->put('listings/orphan.jpg', 'delete');
        Storage::disk()->put('chat/kept.jpg', 'keep');
        Storage::disk()->put('chat/orphan.jpg', 'delete');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/cleanup-storage')
            ->assertOk()
            ->assertJsonPath('data.deleted_files', 2);

        Storage::disk()->assertExists('listings/kept.jpg');
        Storage::disk()->assertExists('chat/kept.jpg');
        Storage::disk()->assertMissing('listings/orphan.jpg');
        Storage::disk()->assertMissing('chat/orphan.jpg');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function medicinePayload(array $overrides = []): array
    {
        return array_merge([
            'brand_name' => 'Score 250 EC',
            'generic_name' => 'Difenoconazole 25% EC',
            'company_name' => 'Syngenta',
            'category' => MedicineCategory::Fungicide->value,
            'target_crops' => 'Rice, Tomato',
            'target_diseases' => 'Rice blast, Anthracnose',
            'dosage_bn' => 'প্রতি লিটার পানিতে ০.৫ মিলি',
            'dosage_en' => '0.5 ml per litre of water',
            'application_method_bn' => 'বিকেলে স্প্রে করুন।',
            'application_method_en' => 'Spray in the late afternoon.',
            'is_organic' => false,
            'is_featured' => false,
        ], $overrides);
    }
}
