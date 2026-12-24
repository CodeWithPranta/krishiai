<?php

namespace Database\Factories;

use App\Models\FarmerCropSale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FarmerCropSale>
 */
class FarmerCropSaleFactory extends Factory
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
            'sale_date' => fake()->dateTimeBetween('-3 months')->format('Y-m-d'),
            'amount' => fake()->randomFloat(2, 500, 50000),
        ];
    }
}
