<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\ListingCategory;
use App\Models\MarketplaceListing;
use App\Models\Union;
use App\Models\Upazila;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingCategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_category_list_returns_only_active_categories_in_display_order(): void
    {
        $first = ListingCategory::query()
            ->where('slug', 'milk_dairy')
            ->firstOrFail();
        $first->update([
            'sort_order' => 0,
            'is_active' => true,
        ]);
        $hidden = ListingCategory::factory()->inactive()->create([
            'slug' => 'hidden_category',
            'sort_order' => 1,
        ]);

        $response = $this->getJson('/api/listing-categories')
            ->assertOk();

        $slugs = collect($response->json('data'))->pluck('slug')->all();

        $this->assertSame($first->slug, $slugs[0]);
        $this->assertContains('other', $slugs);
        $this->assertNotContains($hidden->slug, $slugs);
        $response->assertJsonPath('data.0.name_en', $first->name_en)
            ->assertJsonPath('data.0.name_bn', $first->name_bn);
    }

    public function test_admins_can_create_update_and_delete_categories(): void
    {
        $admin = User::factory()->admin()->create();

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/listing-categories', [
                'slug' => 'fresh_dairy',
                'name_en' => 'Fresh dairy',
                'name_bn' => 'তাজা দুগ্ধজাত পণ্য',
                'emoji' => '🥛',
                'sort_order' => 3,
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'fresh_dairy')
            ->assertJsonPath('data.name_en', 'Fresh dairy')
            ->assertJsonPath('data.is_active', true);

        $categoryId = $created->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/listing-categories/'.$categoryId, [
                'name_en' => 'Milk and dairy',
                'is_active' => false,
                'sort_order' => 8,
            ])
            ->assertOk()
            ->assertJsonPath('data.name_en', 'Milk and dairy')
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.sort_order', 8);

        $this->assertDatabaseHas('listing_categories', [
            'id' => $categoryId,
            'name_en' => 'Milk and dairy',
            'is_active' => false,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/admin/listing-categories/'.$categoryId)
            ->assertNoContent();

        $this->assertDatabaseMissing('listing_categories', ['id' => $categoryId]);
    }

    public function test_admin_category_endpoints_are_restricted_to_admins(): void
    {
        $category = ListingCategory::factory()->create();
        $user = User::factory()->create();

        $this->getJson('/api/admin/listing-categories')->assertUnauthorized();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/admin/listing-categories')
            ->assertForbidden();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/admin/listing-categories', [
                'slug' => 'milk_dairy',
                'name_en' => 'Milk & dairy',
                'name_bn' => 'দুধ ও দুগ্ধজাত পণ্য',
            ])
            ->assertForbidden();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/admin/listing-categories/'.$category->id, ['name_en' => 'Changed'])
            ->assertForbidden();

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/admin/listing-categories/'.$category->id)
            ->assertForbidden();

        $this->assertModelExists($category);
    }

    public function test_category_validation_rejects_duplicate_slugs_and_invalid_payloads(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/listing-categories', [
                'slug' => 'other',
                'name_en' => 'Duplicate',
                'name_bn' => 'ডুপ্লিকেট',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/listing-categories', [
                'slug' => 'Not Valid Slug!',
                'name_en' => '',
                'name_bn' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug', 'name_en', 'name_bn']);
    }

    public function test_categories_in_use_cannot_be_deleted_or_have_their_slug_changed(): void
    {
        $admin = User::factory()->admin()->create();
        $category = ListingCategory::query()
            ->where('slug', 'milk_dairy')
            ->firstOrFail();
        MarketplaceListing::factory()->create(['category' => $category->slug]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/admin/listing-categories/'.$category->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category');

        $this->assertModelExists($category);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/listing-categories/'.$category->id, [
                'slug' => 'renamed_dairy',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');

        $this->assertDatabaseHas('listing_categories', [
            'id' => $category->id,
            'slug' => 'milk_dairy',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/listing-categories/'.$category->id, [
                'name_en' => 'Dairy products',
            ])
            ->assertOk();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/listing-categories')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $category->id,
                'slug' => 'milk_dairy',
                'listings_count' => 1,
            ]);
    }

    public function test_listings_can_be_published_with_a_new_active_category(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->verifiedPhone()->create();
        $location = $this->location();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/listing-categories', [
                'slug' => 'fresh_dairy',
                'name_en' => 'Fresh dairy',
                'name_bn' => 'তাজা দুগ্ধজাত পণ্য',
                'emoji' => '🥛',
            ])
            ->assertCreated();

        $this->actingAs($seller, 'sanctum')
            ->postJson('/api/listings', [
                ...$this->listingPayload($location, $seller->phone),
                'category' => 'fresh_dairy',
            ])
            ->assertCreated()
            ->assertJsonPath('data.category', 'fresh_dairy');

        $this->assertDatabaseHas('marketplace_listings', [
            'user_id' => $seller->id,
            'category' => 'fresh_dairy',
        ]);
    }

    public function test_listings_reject_inactive_or_unknown_categories(): void
    {
        $seller = User::factory()->verifiedPhone()->create();
        $location = $this->location();

        ListingCategory::factory()->inactive()->create(['slug' => 'retired_category']);

        $this->actingAs($seller, 'sanctum')
            ->postJson('/api/listings', [
                ...$this->listingPayload($location, $seller->phone),
                'category' => 'retired_category',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category');

        $this->actingAs($seller, 'sanctum')
            ->postJson('/api/listings', [
                ...$this->listingPayload($location, $seller->phone),
                'category' => 'does_not_exist',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category');

        $this->assertDatabaseCount('marketplace_listings', 0);
    }

    public function test_public_feed_can_filter_by_a_dynamic_category(): void
    {
        ListingCategory::factory()->create(['slug' => 'fresh_dairy']);

        $dairy = MarketplaceListing::factory()->create(['category' => 'fresh_dairy']);
        MarketplaceListing::factory()->create(['category' => 'poultry_livestock']);

        $this->getJson('/api/listings?category=fresh_dairy')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $dairy->id);
    }

    /**
     * Create a complete Division -> Zila -> Upazila -> Union hierarchy.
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

    /**
     * Build a valid publish payload.
     *
     * @param  array{division_id: int, district_id: int, upazila_id: int, union_id: int}  $location
     * @return array<string, mixed>
     */
    private function listingPayload(array $location, string $contactPhone): array
    {
        return [
            'title_bn' => 'দুধ',
            'title_en' => 'Fresh milk',
            'category' => 'poultry_livestock',
            'expected_price' => 120,
            'unit' => 'liter',
            ...$location,
            'village' => 'Sreerampur',
            'contact_phone' => $contactPhone,
        ];
    }
}
