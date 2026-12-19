<?php

namespace Tests\Feature;

use App\MedicineCategory;
use App\Models\Medicine;
use Database\Seeders\SquareProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SquareProductSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_square_catalog_is_seeded_once_and_stays_idempotent(): void
    {
        $this->seed(SquareProductSeeder::class);
        $this->seed(SquareProductSeeder::class);

        $this->assertDatabaseCount('medicines', 60);
        $this->assertSame(60, Medicine::where('company_name', 'Square')->count());
        $this->assertSame(15, Medicine::where('category', MedicineCategory::Seed)->count());
        $this->assertSame(4, Medicine::where('category', MedicineCategory::GrowthRegulator)->count());
        $this->assertSame(15, Medicine::where('category', MedicineCategory::Insecticide)->count());

        $this->assertDatabaseHas('medicines', [
            'brand_name' => 'স্কয়ার সীড',
            'variety' => 'হাইব্রিড ধান উইন ৬০৬',
            'origin' => 'চায়না',
            'category' => MedicineCategory::Seed->value,
        ]);

        $this->assertDatabaseHas('medicines', [
            'brand_name' => 'রোপণ টমেটো-০১',
            'origin' => 'ভারত',
            'category' => MedicineCategory::Seed->value,
        ]);
    }
}
