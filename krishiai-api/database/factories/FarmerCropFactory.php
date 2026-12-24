<?php

namespace Database\Factories;

use App\CropStatus;
use App\LandAreaUnit;
use App\Models\FarmerCrop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FarmerCrop>
 */
class FarmerCropFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'crop_name' => fake()->randomElement(['Rice', 'Tomato', 'Brinjal', 'Jute']),
            'variety' => fake()->word(),
            'land_area' => fake()->randomFloat(2, 0.5, 10),
            'land_area_unit' => LandAreaUnit::Decimal,
            'planting_date' => fake()->dateTimeBetween('-3 months')->format('Y-m-d'),
            'status' => CropStatus::Active,
        ];
    }
}
