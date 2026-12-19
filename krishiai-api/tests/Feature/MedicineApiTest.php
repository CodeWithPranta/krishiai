<?php

namespace Tests\Feature;

use App\MedicineCategory;
use App\Models\Medicine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_medicines_can_be_searched_and_filtered(): void
    {
        $blast = Medicine::factory()->create([
            'brand_name' => 'Score 250 EC',
            'target_diseases' => 'Rice blast',
            'category' => MedicineCategory::Fungicide,
            'is_featured' => true,
        ]);

        Medicine::factory()->create([
            'brand_name' => 'Neem Oil Spray',
            'target_diseases' => 'Aphids',
            'category' => MedicineCategory::Organic,
            'is_organic' => true,
        ]);

        $this->getJson('/api/medicines?search=blast')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $blast->id);

        $this->getJson('/api/medicines?category='.MedicineCategory::Organic->value)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_organic', true);

        $this->getJson('/api/medicines?is_featured=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $blast->id);

        $this->getJson('/api/medicines?is_organic=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.brand_name', 'Neem Oil Spray');
    }

    public function test_seed_products_expose_seed_fields_and_can_be_filtered(): void
    {
        $seed = Medicine::factory()->seed()->create();

        $this->getJson('/api/medicines?category='.MedicineCategory::Seed->value)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $seed->id)
            ->assertJsonPath('data.0.variety', 'হাইব্রিড মরিচ')
            ->assertJsonPath('data.0.origin', 'ভারত')
            ->assertJsonPath('data.0.features_bn', 'ফল ৭-৮ সে.মি.; ৬০-৬৫ দিনে ফসল।');

        $this->getJson('/api/medicines?search=হাইব্রিড মরিচ')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $seed->id);
    }

    public function test_a_single_medicine_can_be_fetched(): void
    {
        $medicine = Medicine::factory()->create(['brand_name' => 'Score 250 EC']);

        $this->assertNotEmpty($medicine->slug);

        $this->getJson('/api/medicines/'.$medicine->id)
            ->assertOk()
            ->assertJsonPath('data.id', $medicine->id)
            ->assertJsonPath('data.slug', $medicine->slug)
            ->assertJsonPath('data.brand_name', 'Score 250 EC');

        $this->getJson('/api/medicines/'.$medicine->slug)
            ->assertOk()
            ->assertJsonPath('data.id', $medicine->id);

        $this->getJson('/api/medicines/999')->assertNotFound();
    }
}
