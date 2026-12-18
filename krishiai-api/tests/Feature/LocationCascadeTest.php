<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\FarmerCrop;
use App\Models\MarketplaceListing;
use App\Models\Union;
use App\Models\Upazila;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationCascadeTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_division_clears_the_location_of_users_and_listings(): void
    {
        $division = Division::factory()->create();
        $district = District::create(['division_id' => $division->id, 'name_en' => 'Khulna', 'name_bn' => 'খুলনা']);
        $upazila = Upazila::create(['district_id' => $district->id, 'name_en' => 'Dumuria', 'name_bn' => 'ডুমুরিয়া']);
        $union = Union::create(['upazila_id' => $upazila->id, 'name_en' => 'Rangpur', 'name_bn' => 'রংপুর']);
        $location = [
            'division_id' => $division->id,
            'district_id' => $district->id,
            'upazila_id' => $upazila->id,
            'union_id' => $union->id,
            'village' => 'শ্রীরামপুর',
        ];
        $user = User::factory()->create($location);
        $listing = MarketplaceListing::factory()->create($location);

        $division->delete();

        $this->assertNull($user->fresh()->division_id);
        $this->assertNull($user->fresh()->district_id);
        $this->assertNull($user->fresh()->upazila_id);
        $this->assertNull($user->fresh()->union_id);
        $this->assertNull($listing->fresh()->division_id);
        $this->assertNull($listing->fresh()->district_id);
        $this->assertNull($listing->fresh()->upazila_id);
        $this->assertNull($listing->fresh()->union_id);
    }

    public function test_deleting_a_user_deletes_their_listings_and_crops(): void
    {
        $user = User::factory()->create();
        $listing = MarketplaceListing::factory()->create(['user_id' => $user->id]);
        $crop = FarmerCrop::create(['user_id' => $user->id, 'crop_name' => 'Rice']);

        $user->delete();

        $this->assertModelMissing($listing);
        $this->assertModelMissing($crop);
    }
}
