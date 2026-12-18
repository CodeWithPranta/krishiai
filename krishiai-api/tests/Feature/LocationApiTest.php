<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\MarketplaceListing;
use App\Models\Union;
use App\Models\Upazila;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_location_endpoints_return_the_cascading_hierarchy(): void
    {
        $division = Division::factory()->create(['name_en' => 'Khulna', 'name_bn' => 'খুলনা']);
        $district = District::factory()->create([
            'division_id' => $division->id,
            'name_en' => 'Khulna',
            'name_bn' => 'খুলনা',
        ]);
        $upazila = Upazila::factory()->create([
            'district_id' => $district->id,
            'name_en' => 'Dumuria',
            'name_bn' => 'ডুমুরিয়া',
        ]);
        $union = Union::factory()->create([
            'upazila_id' => $upazila->id,
            'name_en' => 'Rangpur',
            'name_bn' => 'রংপুর',
        ]);

        $this->getJson('/api/locations/divisions')
            ->assertOk()
            ->assertJsonPath('data.0.id', $division->id);

        $this->getJson('/api/locations/districts?division_id='.$division->id)
            ->assertOk()
            ->assertJsonPath('data.0.id', $district->id);

        $this->getJson('/api/locations/upazilas?district_id='.$district->id)
            ->assertOk()
            ->assertJsonPath('data.0.id', $upazila->id);

        $this->getJson('/api/locations/unions?upazila_id='.$upazila->id)
            ->assertOk()
            ->assertJsonPath('data.0.id', $union->id);
    }

    public function test_villages_are_sourced_from_listings_and_support_search(): void
    {
        $division = Division::factory()->create();
        $district = District::factory()->create(['division_id' => $division->id]);
        $upazila = Upazila::factory()->create(['district_id' => $district->id]);
        $union = Union::factory()->create(['upazila_id' => $upazila->id]);

        MarketplaceListing::factory()->create([
            'division_id' => $division->id,
            'district_id' => $district->id,
            'upazila_id' => $upazila->id,
            'union_id' => $union->id,
            'village' => 'Sreerampur',
        ]);

        MarketplaceListing::factory()->create([
            'division_id' => $division->id,
            'district_id' => $district->id,
            'upazila_id' => $upazila->id,
            'union_id' => $union->id,
            'village' => 'Rangpur',
        ]);

        $this->getJson('/api/locations/villages?union_id='.$union->id)
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/locations/villages?union_id='.$union->id.'&q=Sree')
            ->assertOk()
            ->assertJsonPath('data', ['Sreerampur']);
    }

    public function test_districts_require_a_valid_division(): void
    {
        $this->getJson('/api/locations/districts')->assertUnprocessable();
        $this->getJson('/api/locations/districts?division_id=999')->assertUnprocessable();
    }
}
