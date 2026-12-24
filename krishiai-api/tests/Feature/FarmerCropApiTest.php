<?php

namespace Tests\Feature;

use App\CropExpenseCategory;
use App\CropStatus;
use App\Models\FarmerCrop;
use App\Models\FarmerCropExpense;
use App\Models\FarmerCropSale;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FarmerCropApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_read_or_write_the_crop_ledger(): void
    {
        $this->getJson('/api/my-crops')->assertUnauthorized();

        $this->postJson('/api/my-crops', [])->assertUnauthorized();
    }

    public function test_my_crops_lists_only_the_authenticated_farmers_crops_with_their_totals(): void
    {
        $farmer = User::factory()->create();

        $crop = FarmerCrop::factory()->for($farmer)->create(['crop_name' => 'Rice']);
        FarmerCropExpense::factory()->for($crop)->create(['cost' => 1200.50]);
        FarmerCropExpense::factory()->for($crop)->create(['cost' => 350]);
        FarmerCropSale::factory()->for($crop)->create(['amount' => 2500]);

        FarmerCrop::factory()->create(['crop_name' => 'Another farmer rice']);

        $this->actingAs($farmer, 'sanctum')
            ->getJson('/api/my-crops')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.crop_name', 'Rice')
            ->assertJsonPath('data.0.total_expenses', 1550.5)
            ->assertJsonPath('data.0.total_sales', 2500)
            ->assertJsonPath('data.0.profit', 949.5)
            ->assertJsonPath('summary', [
                'year' => null,
                'total_expenses' => 1550.5,
                'total_sales' => 2500,
                'profit' => 949.5,
            ]);
    }

    public function test_a_year_filter_narrows_the_crops_and_totals_to_that_calendar_year(): void
    {
        $farmer = User::factory()->create();

        // Planted and fully accounted for in 2025.
        $aman = FarmerCrop::factory()->for($farmer)->create(['crop_name' => 'Aman rice', 'planting_date' => '2025-07-01']);
        FarmerCropExpense::factory()->for($aman)->create(['expense_date' => '2025-08-01', 'cost' => 1000]);
        FarmerCropSale::factory()->for($aman)->create(['sale_date' => '2025-11-01', 'amount' => 3000]);

        // Spans both years: planted in 2025 and sold in 2026.
        $potato = FarmerCrop::factory()->for($farmer)->create(['crop_name' => 'Potato', 'planting_date' => '2025-11-10']);
        FarmerCropExpense::factory()->for($potato)->create(['expense_date' => '2025-11-15', 'cost' => 500]);
        FarmerCropExpense::factory()->for($potato)->create(['expense_date' => '2026-01-05', 'cost' => 300]);
        FarmerCropSale::factory()->for($potato)->create(['sale_date' => '2026-02-20', 'amount' => 1500]);

        $this->actingAs($farmer, 'sanctum')
            ->getJson('/api/my-crops?year=2026')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.crop_name', 'Potato')
            ->assertJsonPath('data.0.total_expenses', 300)
            ->assertJsonPath('data.0.total_sales', 1500)
            ->assertJsonPath('data.0.profit', 1200)
            ->assertJsonPath('summary', [
                'year' => 2026,
                'total_expenses' => 300,
                'total_sales' => 1500,
                'profit' => 1200,
            ]);

        $this->actingAs($farmer, 'sanctum')
            ->getJson('/api/my-crops?year=2025')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('summary', [
                'year' => 2025,
                'total_expenses' => 1500,
                'total_sales' => 3000,
                'profit' => 1500,
            ]);

        $this->actingAs($farmer, 'sanctum')
            ->getJson('/api/my-crops')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('summary', [
                'year' => null,
                'total_expenses' => 1800,
                'total_sales' => 4500,
                'profit' => 2700,
            ]);
    }

    public function test_available_years_cover_planting_and_ledger_dates_and_the_current_year(): void
    {
        $this->travelTo('2026-06-15 12:00:00');

        $farmer = User::factory()->create();

        $crop = FarmerCrop::factory()->for($farmer)->create(['crop_name' => 'Rice', 'planting_date' => '2023-07-01']);
        FarmerCropExpense::factory()->for($crop)->create(['expense_date' => '2024-08-01']);
        FarmerCropSale::factory()->for($crop)->create(['sale_date' => '2025-11-01']);

        FarmerCrop::factory()->create(['crop_name' => 'Another farmer jute', 'planting_date' => '2020-01-01']);

        $this->actingAs($farmer, 'sanctum')
            ->getJson('/api/my-crops')
            ->assertOk()
            ->assertJsonPath('years', [2026, 2025, 2024, 2023]);
    }

    public function test_a_crop_without_a_planting_date_is_listed_in_the_year_it_was_added(): void
    {
        $this->travelTo('2026-06-15 12:00:00');

        $farmer = User::factory()->create();

        FarmerCrop::factory()->for($farmer)->create(['crop_name' => 'Mango', 'planting_date' => null]);

        $this->actingAs($farmer, 'sanctum')
            ->getJson('/api/my-crops?year=2026')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.crop_name', 'Mango')
            ->assertJsonPath('data.0.total_expenses', 0);

        $this->actingAs($farmer, 'sanctum')
            ->getJson('/api/my-crops?year=2025')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_an_invalid_year_filter_returns_422(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/my-crops?year=20')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('year');
    }

    public function test_a_farmer_can_add_a_crop_with_its_land_area_and_planting_date(): void
    {
        $farmer = User::factory()->create();

        $this->actingAs($farmer, 'sanctum')
            ->postJson('/api/my-crops', [
                'crop_name' => 'Brinjal',
                'variety' => 'Kalo',
                'land_area' => '50',
                'land_area_unit' => 'decimal',
                'planting_date' => '2026-11-01',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.crop_name', 'Brinjal')
            ->assertJsonPath('data.land_area', 50)
            ->assertJsonPath('data.land_area_unit', 'decimal')
            ->assertJsonPath('data.planting_date', '2026-11-01')
            ->assertJsonPath('data.status', CropStatus::Active->value)
            ->assertJsonPath('data.total_expenses', 0)
            ->assertJsonPath('data.profit', 0);

        $this->assertDatabaseHas('farmer_crops', [
            'user_id' => $farmer->id,
            'crop_name' => 'Brinjal',
            'land_area_unit' => 'decimal',
            'status' => CropStatus::Active->value,
        ]);
    }

    public function test_adding_a_crop_requires_a_name(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/my-crops', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('crop_name');

        $this->assertDatabaseCount('farmer_crops', 0);
    }

    #[DataProvider('invalidCropPayloads')]
    public function test_adding_a_crop_with_invalid_fields_returns_422(array $overrides, string $error): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/my-crops', [
                'crop_name' => 'Rice',
                'land_area' => 10,
                'land_area_unit' => 'decimal',
                'planting_date' => '2026-07-01',
                ...$overrides,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($error);

        $this->assertDatabaseCount('farmer_crops', 0);
    }

    public static function invalidCropPayloads(): array
    {
        return [
            'land area without a unit' => [['land_area_unit' => null], 'land_area_unit'],
            'unknown land unit' => [['land_area_unit' => 'hectare'], 'land_area_unit'],
            'negative land area' => [['land_area' => -1], 'land_area'],
            'planting date in another format' => [['planting_date' => '01/07/2026'], 'planting_date'],
        ];
    }

    public function test_owners_can_update_their_crop_and_clear_the_land_area(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create([
            'variety' => 'Local',
            'land_area' => 50,
            'land_area_unit' => 'decimal',
            'status' => CropStatus::Active,
        ]);

        $this->actingAs($farmer, 'sanctum')
            ->putJson('/api/my-crops/'.$crop->id, [
                'crop_name' => 'Hybrid tomato',
                'variety' => null,
                'land_area' => null,
                'land_area_unit' => null,
                'planting_date' => '2026-10-20',
                'status' => CropStatus::Harvested->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.crop_name', 'Hybrid tomato')
            ->assertJsonPath('data.land_area', null)
            ->assertJsonPath('data.land_area_unit', null)
            ->assertJsonPath('data.planting_date', '2026-10-20')
            ->assertJsonPath('data.status', CropStatus::Harvested->value);

        $this->assertDatabaseHas('farmer_crops', [
            'id' => $crop->id,
            'crop_name' => 'Hybrid tomato',
            'land_area' => null,
            'land_area_unit' => null,
            'variety' => null,
        ]);
    }

    public function test_the_crop_detail_lists_expenses_and_sales_newest_first(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create(['crop_name' => 'Rice']);

        $fertilizer = FarmerCropExpense::factory()->for($crop)->create(['expense_date' => '2026-08-01', 'cost' => 800]);
        $seed = FarmerCropExpense::factory()->for($crop)->create(['expense_date' => '2026-07-01', 'cost' => 200]);
        $sale = FarmerCropSale::factory()->for($crop)->create(['sale_date' => '2026-11-01', 'amount' => 3000]);

        FarmerCropExpense::factory()->create(['item_name' => 'Another farmer expense']);

        $this->actingAs($farmer, 'sanctum')
            ->getJson('/api/my-crops/'.$crop->id)
            ->assertOk()
            ->assertJsonPath('data.crop_name', 'Rice')
            ->assertJsonPath('data.total_expenses', 1000)
            ->assertJsonPath('data.total_sales', 3000)
            ->assertJsonPath('data.profit', 2000)
            ->assertJsonPath('data.expenses.0.id', $fertilizer->id)
            ->assertJsonPath('data.expenses.0.expense_date', '2026-08-01')
            ->assertJsonPath('data.expenses.0.cost', 800)
            ->assertJsonPath('data.expenses.1.id', $seed->id)
            ->assertJsonPath('data.sales.0.id', $sale->id)
            ->assertJsonPath('data.sales.0.amount', 3000);
    }

    #[DataProvider('usersWithoutAccess')]
    public function test_users_who_do_not_own_a_crop_get_404_for_it(Closure $makeUser): void
    {
        $crop = FarmerCrop::factory()->create(['crop_name' => 'Rice']);

        $this->actingAs($makeUser(), 'sanctum')->getJson('/api/my-crops/'.$crop->id)->assertNotFound();

        $this->actingAs($makeUser(), 'sanctum')->putJson('/api/my-crops/'.$crop->id, ['crop_name' => 'Hijacked'])->assertNotFound();

        $this->actingAs($makeUser(), 'sanctum')->deleteJson('/api/my-crops/'.$crop->id)->assertNotFound();

        $this->assertSame('Rice', $crop->fresh()->crop_name);
    }

    public function test_owners_can_delete_their_crop_with_its_expenses_and_sales(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();
        $expense = FarmerCropExpense::factory()->for($crop)->create();
        $sale = FarmerCropSale::factory()->for($crop)->create();

        $this->actingAs($farmer, 'sanctum')
            ->deleteJson('/api/my-crops/'.$crop->id)
            ->assertNoContent();

        $this->assertModelMissing($crop);
        $this->assertModelMissing($expense);
        $this->assertModelMissing($sale);
    }

    public function test_owners_can_record_an_expense_on_their_crop(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();

        $this->actingAs($farmer, 'sanctum')
            ->postJson('/api/my-crops/'.$crop->id.'/expenses', [
                'expense_date' => '2026-08-15',
                'category' => CropExpenseCategory::Fertilizer->value,
                'item_name' => 'Urea 10 kg',
                'cost' => 450.5,
                'notes' => 'Top dressing',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.farmer_crop_id', $crop->id)
            ->assertJsonPath('data.category', 'fertilizer')
            ->assertJsonPath('data.item_name', 'Urea 10 kg')
            ->assertJsonPath('data.cost', 450.5);

        $expense = FarmerCropExpense::query()->firstOrFail();

        $this->assertSame($crop->id, $expense->farmer_crop_id);
        $this->assertSame('2026-08-15', $expense->expense_date->toDateString());
        $this->assertSame(450.5, (float) $expense->cost);
    }

    public function test_an_expense_without_a_cost_is_recorded_as_free(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();

        $this->actingAs($farmer, 'sanctum')
            ->postJson('/api/my-crops/'.$crop->id.'/expenses', [
                'expense_date' => '2026-08-15',
                'category' => CropExpenseCategory::Labor->value,
                'item_name' => 'Own weeding',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.cost', 0);

        $this->assertDatabaseHas('farmer_crop_expenses', ['farmer_crop_id' => $crop->id, 'cost' => 0]);
    }

    public function test_recording_an_expense_requires_a_date_category_and_item(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();

        $this->actingAs($farmer, 'sanctum')
            ->postJson('/api/my-crops/'.$crop->id.'/expenses', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['expense_date', 'category', 'item_name']);

        $this->assertDatabaseCount('farmer_crop_expenses', 0);
    }

    #[DataProvider('invalidExpensePayloads')]
    public function test_recording_an_expense_with_invalid_fields_returns_422(array $overrides, string $error): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();

        $this->actingAs($farmer, 'sanctum')
            ->postJson('/api/my-crops/'.$crop->id.'/expenses', [
                'expense_date' => '2026-08-15',
                'category' => CropExpenseCategory::Fertilizer->value,
                'item_name' => 'Urea',
                'cost' => 450,
                ...$overrides,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($error);
    }

    public static function invalidExpensePayloads(): array
    {
        return [
            'date in another format' => [['expense_date' => '15-08-2026'], 'expense_date'],
            'unknown category' => [['category' => 'tractor'], 'category'],
            'negative cost' => [['cost' => -5], 'cost'],
        ];
    }

    public function test_recording_an_expense_for_another_farmers_crop_gets_404(): void
    {
        $crop = FarmerCrop::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/my-crops/'.$crop->id.'/expenses', [
                'expense_date' => '2026-08-15',
                'category' => CropExpenseCategory::Fertilizer->value,
                'item_name' => 'Urea',
                'cost' => 450,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('farmer_crop_expenses', 0);
    }

    public function test_owners_can_update_and_delete_their_expenses(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();
        $expense = FarmerCropExpense::factory()->for($crop)->create([
            'item_name' => 'Urea',
            'cost' => 450,
        ]);

        $this->actingAs($farmer, 'sanctum')
            ->putJson('/api/my-crops/expenses/'.$expense->id, [
                'expense_date' => $expense->expense_date->toDateString(),
                'category' => CropExpenseCategory::Fertilizer->value,
                'item_name' => 'Urea 15 kg',
                'cost' => 675,
                'notes' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.item_name', 'Urea 15 kg')
            ->assertJsonPath('data.cost', 675);

        $this->assertDatabaseHas('farmer_crop_expenses', ['id' => $expense->id, 'item_name' => 'Urea 15 kg', 'cost' => 675]);

        $this->actingAs($farmer, 'sanctum')
            ->deleteJson('/api/my-crops/expenses/'.$expense->id)
            ->assertNoContent();

        $this->assertModelMissing($expense);
    }

    #[DataProvider('usersWithoutAccess')]
    public function test_users_who_do_not_own_an_expense_get_404_for_it(Closure $makeUser): void
    {
        $expense = FarmerCropExpense::factory()->create();
        $payload = [
            'expense_date' => '2026-08-15',
            'category' => CropExpenseCategory::Fertilizer->value,
            'item_name' => 'Hijacked',
            'cost' => 1,
        ];

        $this->actingAs($makeUser(), 'sanctum')
            ->putJson('/api/my-crops/expenses/'.$expense->id, $payload)
            ->assertNotFound();

        $this->actingAs($makeUser(), 'sanctum')->deleteJson('/api/my-crops/expenses/'.$expense->id)->assertNotFound();

        $this->assertSame($expense->item_name, $expense->fresh()->item_name);
    }

    public function test_owners_can_record_a_sale_and_get_the_price_per_unit(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();

        $this->actingAs($farmer, 'sanctum')
            ->postJson('/api/my-crops/'.$crop->id.'/sales', [
                'sale_date' => '2026-11-20',
                'amount' => 12000,
                'quantity' => 40,
                'unit' => 'maund',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.amount', 12000)
            ->assertJsonPath('data.quantity', 40)
            ->assertJsonPath('data.unit', 'maund')
            ->assertJsonPath('data.unit_price', 300);

        $this->assertDatabaseHas('farmer_crop_sales', [
            'farmer_crop_id' => $crop->id,
            'amount' => 12000,
            'unit' => 'maund',
        ]);
    }

    public function test_a_sale_without_a_quantity_keeps_no_unit(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();

        $this->actingAs($farmer, 'sanctum')
            ->postJson('/api/my-crops/'.$crop->id.'/sales', [
                'sale_date' => '2026-11-20',
                'amount' => 12000,
                'quantity' => null,
                'unit' => 'kg',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.quantity', null)
            ->assertJsonPath('data.unit', null)
            ->assertJsonPath('data.unit_price', null);

        $this->assertDatabaseHas('farmer_crop_sales', ['farmer_crop_id' => $crop->id, 'unit' => null]);
    }

    public function test_recording_a_sale_requires_a_date_and_an_amount(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();

        $this->actingAs($farmer, 'sanctum')
            ->postJson('/api/my-crops/'.$crop->id.'/sales', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sale_date', 'amount']);

        $this->assertDatabaseCount('farmer_crop_sales', 0);
    }

    public function test_a_sale_quantity_requires_a_unit(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();

        $this->actingAs($farmer, 'sanctum')
            ->postJson('/api/my-crops/'.$crop->id.'/sales', [
                'sale_date' => '2026-11-20',
                'amount' => 12000,
                'quantity' => 40,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('unit');
    }

    public function test_users_who_do_not_own_a_sale_get_404_for_it(): void
    {
        $farmer = User::factory()->create();
        $crop = FarmerCrop::factory()->for($farmer)->create();
        $sale = FarmerCropSale::factory()->for($crop)->create(['amount' => 12000]);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->putJson('/api/my-crops/sales/'.$sale->id, ['sale_date' => '2026-11-20', 'amount' => 1])
            ->assertNotFound();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->deleteJson('/api/my-crops/sales/'.$sale->id)
            ->assertNotFound();

        $this->actingAs($farmer, 'sanctum')
            ->deleteJson('/api/my-crops/sales/'.$sale->id)
            ->assertNoContent();

        $this->assertModelMissing($sale);
    }

    /**
     * Accounts that must never see another farmer's ledger.
     *
     * @return array<string, array{Closure}>
     */
    public static function usersWithoutAccess(): array
    {
        return [
            'another farmer' => [fn () => User::factory()->create()],
            'an administrator' => [fn () => User::factory()->admin()->create()],
        ];
    }
}
