<?php

namespace Database\Factories;

use App\CropExpenseCategory;
use App\Models\FarmerCropExpense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FarmerCropExpense>
 */
class FarmerCropExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'farmer_crop_id' => FarmerCropFactory::new(),
            'expense_date' => fake()->dateTimeBetween('-6 months')->format('Y-m-d'),
            'category' => fake()->randomElement(CropExpenseCategory::cases()),
            'item_name' => fake()->randomElement(['Urea', 'DAP', 'Muriate of potash', 'Neem oil', 'Power tiller hire']),
            'cost' => fake()->randomFloat(2, 50, 5000),
        ];
    }
}
