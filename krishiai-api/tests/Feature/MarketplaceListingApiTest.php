<?php

namespace Tests\Feature;

use App\ListingModeration;
use App\ListingStatus;
use App\Models\District;
use App\Models\Division;
use App\Models\MarketplaceListing;
use App\Models\Union;
use App\Models\Upazila;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceListingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_feed_defaults_to_available_listings_and_supports_filters(): void
    {
        $location = $this->location();
        $otherLocation = $this->location();

        $matching = MarketplaceListing::factory()->create([
            ...$location,
            'village' => 'Sreerampur',
            'category' => 'poultry_livestock',
            'title_en' => 'Deshi ducks',
            'status' => ListingStatus::Available,
        ]);

        MarketplaceListing::factory()->create([
            ...$location,
            'village' => 'Rangpur',
            'category' => 'crops_vegetables',
            'status' => ListingStatus::Sold,
        ]);

        MarketplaceListing::factory()->create([
            ...$otherLocation,
            'category' => 'poultry_livestock',
            'status' => ListingStatus::Available,
        ]);

        $this->getJson('/api/listings')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/listings?division_id='.$location['division_id'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);

        $this->getJson('/api/listings?category='.'crops_vegetables')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/listings?search=ducks')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_showing_a_listing_increments_its_view_count(): void
    {
        $listing = MarketplaceListing::factory()->create([
            'views_count' => 5,
            'images' => ['listings/duck.jpg'],
        ]);

        $this->getJson('/api/listings/'.$listing->id)
            ->assertOk()
            ->assertJsonPath('data.views_count', 6)
            ->assertJsonPath('data.slug', $listing->slug)
            ->assertJsonPath('data.image_paths.0', 'listings/duck.jpg');

        $this->assertDatabaseHas('marketplace_listings', [
            'id' => $listing->id,
            'views_count' => 6,
        ]);
    }

    public function test_listings_can_be_fetched_by_their_readable_slug(): void
    {
        $listing = MarketplaceListing::factory()->create([
            'title_en' => 'Fresh Bagda Shrimp',
        ]);

        $this->assertSame('fresh-bagda-shrimp', $listing->slug);

        $this->getJson('/api/listings/'.$listing->slug)
            ->assertOk()
            ->assertJsonPath('data.id', $listing->id)
            ->assertJsonPath('data.slug', 'fresh-bagda-shrimp');
    }

    public function test_duplicate_listing_titles_receive_unique_slugs(): void
    {
        $first = MarketplaceListing::factory()->create(['title_en' => 'Same Title']);
        $second = MarketplaceListing::factory()->create(['title_en' => 'Same Title']);

        $this->assertSame('same-title', $first->slug);
        $this->assertSame('same-title-2', $second->slug);
    }

    public function test_guests_cannot_publish_listings(): void
    {
        $this->postJson('/api/listings', [])->assertUnauthorized();
    }

    public function test_authenticated_sellers_can_publish_a_listing_with_photos(): void
    {
        Storage::fake();

        $user = User::factory()->verifiedPhone()->create();
        $location = $this->location();

        $response = $this->actingAs($user, 'sanctum')->post(
            '/api/listings',
            [
                ...$this->validPayload($location, $user->phone),
                'images' => [UploadedFile::fake()->image('duck.jpg', 200, 200)],
            ],
            ['Accept' => 'application/json'],
        );

        $response->assertStatus(201)
            ->assertJsonPath('data.title_bn', 'দেশি হাঁস')
            ->assertJsonPath('data.status', ListingStatus::Available->value)
            ->assertJsonCount(1, 'data.images');

        $listing = MarketplaceListing::query()->firstOrFail();

        $this->assertSame($user->id, $listing->user_id);
        $this->assertCount(1, $listing->images);
        Storage::disk()->assertExists($listing->images[0]);
    }

    public function test_publishing_requires_a_consistent_location_hierarchy(): void
    {
        $user = User::factory()->verifiedPhone()->create();
        $location = $this->location();
        $otherLocation = $this->location();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/listings', [
                ...$this->validPayload($location, $user->phone),
                'district_id' => $otherLocation['district_id'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('district_id');

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/listings', [
                ...$this->validPayload($location, $user->phone),
                'village' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('village');
    }

    public function test_publishing_requires_a_verified_phone_number(): void
    {
        $user = User::factory()->create([
            'phone' => '01712345678',
            'phone_verified_at' => null,
            'provider' => 'google',
            'provider_id' => 'google-123',
        ]);
        $location = $this->location();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/listings', $this->validPayload($location, '01712345678'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('contact_phone');

        $this->assertDatabaseCount('marketplace_listings', 0);
    }

    public function test_contact_phone_must_match_the_sellers_verified_number(): void
    {
        $user = User::factory()->verifiedPhone()->create();
        $location = $this->location();
        $otherPhone = $user->phone === '01712345678' ? '01812345678' : '01712345678';

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/listings', $this->validPayload($location, $otherPhone))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('contact_phone');

        $this->assertDatabaseCount('marketplace_listings', 0);
    }

    public function test_unverified_sellers_cannot_update_listings(): void
    {
        $owner = User::factory()->create([
            'phone' => '01712345678',
            'phone_verified_at' => null,
            'provider' => 'facebook',
            'provider_id' => 'facebook-123',
        ]);
        $listing = MarketplaceListing::factory()->create([
            ...$this->location(),
            'user_id' => $owner->id,
        ]);
        $originalPhone = $listing->contact_phone;

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/listings/'.$listing->id, ['title_en' => 'Updated without phone'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('contact_phone');

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/listings/'.$listing->id, ['contact_phone' => '01712345678'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('contact_phone');

        $this->assertSame($originalPhone, $listing->refresh()->contact_phone);
        $this->assertNotSame('Updated without phone', $listing->title_en);
    }

    public function test_contact_phone_update_must_match_the_verified_number(): void
    {
        $owner = User::factory()->verifiedPhone()->create();
        $listing = MarketplaceListing::factory()->create([
            ...$this->location(),
            'user_id' => $owner->id,
        ]);
        $otherPhone = $owner->phone === '01712345678' ? '01812345678' : '01712345678';

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/listings/'.$listing->id, ['contact_phone' => $otherPhone])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('contact_phone');

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/listings/'.$listing->id, ['contact_phone' => '+880'.substr($owner->phone, 1)])
            ->assertOk()
            ->assertJsonPath('data.contact_phone', '+880'.substr($owner->phone, 1));
    }

    public function test_owners_can_update_images_and_mark_a_listing_sold(): void
    {
        Storage::fake();

        $owner = User::factory()->verifiedPhone()->create();
        $listing = MarketplaceListing::factory()->create([
            ...$this->location(),
            'user_id' => $owner->id,
            'images' => ['listings/old.jpg'],
            'status' => ListingStatus::Available,
        ]);

        Storage::disk()->put('listings/old.jpg', 'old-image');

        $this->actingAs($owner, 'sanctum')
            ->post('/api/listings/'.$listing->id, [
                '_method' => 'PUT',
                'title_en' => 'Updated ducks',
                'status' => ListingStatus::Sold->value,
                'removed_images' => ['listings/old.jpg'],
                'images' => [UploadedFile::fake()->image('new.jpg', 200, 200)],
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.title_en', 'Updated ducks')
            ->assertJsonPath('data.status', ListingStatus::Sold->value);

        $listing->refresh();

        Storage::disk()->assertMissing('listings/old.jpg');
        $this->assertCount(1, $listing->images);
        Storage::disk()->assertExists($listing->images[0]);
    }

    public function test_owners_can_update_a_listing_through_its_slug(): void
    {
        $owner = User::factory()->verifiedPhone()->create();
        $listing = MarketplaceListing::factory()->create([
            ...$this->location(),
            'user_id' => $owner->id,
            'title_en' => 'Slug Update Ducks',
            'status' => ListingStatus::Available,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/listings/'.$listing->slug, [
                'title_en' => 'Renamed ducks',
                'status' => ListingStatus::Sold->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.title_en', 'Renamed ducks');

        $this->assertSame('slug-update-ducks', $listing->refresh()->slug);
    }

    public function test_other_users_cannot_update_or_delete_a_listing(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $listing = MarketplaceListing::factory()->create([
            ...$this->location(),
            'user_id' => $owner->id,
        ]);

        $this->actingAs($intruder, 'sanctum')
            ->putJson('/api/listings/'.$listing->id, ['title_en' => 'Hijacked'])
            ->assertForbidden();

        $this->actingAs($intruder, 'sanctum')
            ->deleteJson('/api/listings/'.$listing->id)
            ->assertForbidden();

        $this->assertModelExists($listing);
    }

    public function test_owners_can_delete_their_listing(): void
    {
        Storage::fake();

        $owner = User::factory()->create();
        $listing = MarketplaceListing::factory()->create([
            ...$this->location(),
            'user_id' => $owner->id,
            'images' => ['listings/gone.jpg'],
        ]);

        Storage::disk()->put('listings/gone.jpg', 'image');

        $this->actingAs($owner, 'sanctum')
            ->deleteJson('/api/listings/'.$listing->id)
            ->assertNoContent();

        $this->assertModelMissing($listing);
        Storage::disk()->assertMissing('listings/gone.jpg');
    }

    public function test_my_listings_only_returns_the_authenticated_sellers_listings(): void
    {
        $seller = User::factory()->create();
        $own = MarketplaceListing::factory()->create(['user_id' => $seller->id]);
        MarketplaceListing::factory()->create();

        $this->actingAs($seller, 'sanctum')
            ->getJson('/api/my-listings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    public function test_new_listings_stay_private_until_an_admin_approves_them(): void
    {
        Storage::fake();

        $user = User::factory()->verifiedPhone()->create();
        $location = $this->location();

        $this->actingAs($user, 'sanctum')
            ->post(
                '/api/listings',
                $this->validPayload($location, $user->phone),
                ['Accept' => 'application/json'],
            )
            ->assertStatus(201)
            ->assertJsonPath('data.moderation_status', ListingModeration::Pending->value);

        $listing = MarketplaceListing::query()->firstOrFail();

        // Drop the authenticated user from the previous request.
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/listings')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/listings/'.$listing->id)->assertNotFound();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/listings/'.$listing->id)
            ->assertOk()
            ->assertJsonPath('data.moderation_status', ListingModeration::Pending->value);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/my-listings')
            ->assertOk()
            ->assertJsonPath('data.0.moderation_status', ListingModeration::Pending->value);
    }

    public function test_admins_can_approve_or_reject_listings(): void
    {
        $admin = User::factory()->admin()->create();
        $listing = MarketplaceListing::factory()->pending()->create();
        $other = MarketplaceListing::factory()->pending()->create();

        $this->actingAs($listing->user, 'sanctum')
            ->patchJson('/api/admin/listings/'.$listing->id.'/moderation', [
                'moderation_status' => ListingModeration::Approved->value,
            ])
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/listings/'.$listing->id.'/moderation', [
                'moderation_status' => ListingModeration::Approved->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.moderation_status', ListingModeration::Approved->value);

        $this->getJson('/api/listings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $listing->id);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/listings/'.$other->id.'/moderation', [
                'moderation_status' => ListingModeration::Rejected->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.moderation_status', ListingModeration::Rejected->value);

        $this->getJson('/api/listings')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_editing_a_rejected_listing_resubmits_it_for_review(): void
    {
        $owner = User::factory()->verifiedPhone()->create();
        $listing = MarketplaceListing::factory()->create([
            ...$this->location(),
            'user_id' => $owner->id,
            'moderation_status' => ListingModeration::Rejected,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/listings/'.$listing->id, ['title_en' => 'Improved ducks'])
            ->assertOk()
            ->assertJsonPath('data.moderation_status', ListingModeration::Pending->value);
    }

    public function test_photos_beyond_the_six_image_limit_are_deleted_from_storage(): void
    {
        Storage::fake();

        $owner = User::factory()->verifiedPhone()->create();
        $listing = MarketplaceListing::factory()->create([
            ...$this->location(),
            'user_id' => $owner->id,
            'images' => ['listings/1.jpg', 'listings/2.jpg', 'listings/3.jpg', 'listings/4.jpg', 'listings/5.jpg', 'listings/6.jpg'],
        ]);

        $this->actingAs($owner, 'sanctum')
            ->post('/api/listings/'.$listing->id, [
                '_method' => 'PUT',
                'images' => [
                    UploadedFile::fake()->image('new-a.jpg', 200, 200),
                    UploadedFile::fake()->image('new-b.jpg', 200, 200),
                ],
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertCount(6, $listing->refresh()->images);
        $this->assertSame([], Storage::disk()->allFiles('listings/'.$owner->id));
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
    private function validPayload(array $location, string $contactPhone = '+8801712345678'): array
    {
        return [
            'title_bn' => 'দেশি হাঁস',
            'title_en' => 'Deshi ducks',
            'category' => 'poultry_livestock',
            'description_bn' => 'হাওরের দেশি হাঁস।',
            'description_en' => 'Free-range ducks from the haor.',
            'expected_price' => 650,
            'unit' => 'piece',
            'is_negotiable' => true,
            'available_quantity' => 40,
            ...$location,
            'village' => 'Sreerampur',
            'contact_phone' => $contactPhone,
        ];
    }
}
