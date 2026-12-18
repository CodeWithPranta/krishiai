<?php

namespace Tests\Feature;

use App\Models\MarketplaceListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceListingObserverTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_listing_deletes_its_images_from_storage(): void
    {
        Storage::fake();
        $listing = MarketplaceListing::factory()->create([
            'images' => ['listings/alpha.jpg', 'listings/bravo.jpg'],
        ]);
        Storage::disk()->put('listings/alpha.jpg', 'alpha');
        Storage::disk()->put('listings/bravo.jpg', 'bravo');

        $listing->delete();

        Storage::disk()->assertMissing('listings/alpha.jpg');
        Storage::disk()->assertMissing('listings/bravo.jpg');
        $this->assertDatabaseCount('marketplace_listings', 0);
    }

    public function test_deleting_a_listing_leaves_other_listings_images_untouched(): void
    {
        Storage::fake();
        $deletedListing = MarketplaceListing::factory()->create([
            'images' => ['listings/alpha.jpg'],
        ]);
        $remainingListing = MarketplaceListing::factory()->create([
            'images' => ['listings/bravo.jpg'],
        ]);
        Storage::disk()->put('listings/alpha.jpg', 'alpha');
        Storage::disk()->put('listings/bravo.jpg', 'bravo');

        $deletedListing->delete();

        Storage::disk()->assertMissing('listings/alpha.jpg');
        Storage::disk()->assertExists('listings/bravo.jpg');
        $this->assertModelExists($remainingListing);
    }

    public function test_deleting_a_listing_without_images_does_not_fail(): void
    {
        $listing = MarketplaceListing::factory()->create(['images' => null]);

        $this->assertTrue($listing->delete());

        $this->assertDatabaseCount('marketplace_listings', 0);
    }
}
