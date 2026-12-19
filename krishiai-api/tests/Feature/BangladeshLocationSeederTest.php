<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Division;
use App\Models\Union;
use App\Models\Upazila;
use App\Models\User;
use Database\Seeders\BangladeshLocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BangladeshLocationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_the_complete_national_hierarchy_with_canonical_names(): void
    {
        $this->seed(BangladeshLocationSeeder::class);

        $this->assertSame(8, Division::count());
        $this->assertSame(64, District::count());
        $this->assertSame(504, Upazila::count());
        $this->assertSame(4964, Union::count());

        $this->assertDatabaseHas('divisions', ['name_en' => 'Barishal']);
        $this->assertDatabaseMissing('divisions', ['name_en' => 'Barisal']);
        $this->assertDatabaseHas('districts', ['name_en' => 'Bogura']);
        $this->assertDatabaseMissing('districts', ['name_en' => 'Bogra']);

        // Two real unions share the English name; the Bangla names differ.
        $this->assertSame(2, Union::query()->where('name_en', 'Natai')->count());
    }

    public function test_it_reuses_renames_and_prunes_existing_rows(): void
    {
        $legacy = Division::factory()->create([
            'name_en' => 'Barisal',
            'name_bn' => 'বরিশাল',
        ]);
        $legacyUser = User::factory()->create(['division_id' => $legacy->id]);

        $stray = Division::factory()->create([
            'name_en' => 'Atlantis',
            'name_bn' => 'আটলান্টিস',
        ]);
        $strayUser = User::factory()->create(['division_id' => $stray->id]);

        $this->seed(BangladeshLocationSeeder::class);

        $this->assertSame($legacy->id, Division::query()->where('name_bn', 'বরিশাল')->sole()->id);
        $this->assertDatabaseHas('divisions', ['id' => $legacy->id, 'name_en' => 'Barishal']);
        $this->assertDatabaseMissing('divisions', ['id' => $stray->id]);
        $this->assertSame($legacy->id, $legacyUser->refresh()->division_id);
        $this->assertNull($strayUser->refresh()->division_id);

        $counts = [Division::count(), District::count(), Upazila::count(), Union::count()];

        $this->seed(BangladeshLocationSeeder::class);

        $this->assertSame($counts, [Division::count(), District::count(), Upazila::count(), Union::count()]);
        $this->assertSame($legacy->id, Division::query()->where('name_bn', 'বরিশাল')->sole()->id);
    }
}
