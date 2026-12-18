<?php

namespace Database\Factories;

use App\MedicineCategory;
use App\Models\Medicine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medicine>
 */
class MedicineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'brand_name' => fake()->unique()->bothify('Brand-####'),
            'generic_name' => fake()->word().' 25% EC',
            'company_name' => fake()->randomElement(['Syngenta', 'Bayer', 'ACI', 'Organic Solution']),
            'category' => fake()->randomElement(MedicineCategory::cases()),
            'target_crops' => 'Rice, Tomato, Brinjal',
            'target_diseases' => 'Blast, Late blight, Stem borer',
            'dosage_bn' => 'প্রতি লিটার পানিতে ১ মিলি',
            'dosage_en' => '1 ml per litre of water',
            'application_method_bn' => 'বিকেলে স্প্রে করুন।',
            'application_method_en' => 'Spray in the late afternoon.',
            'is_organic' => false,
            'is_featured' => false,
        ];
    }

    /**
     * Indicate that the medicine is an organic remedy.
     */
    public function organic(): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => MedicineCategory::Organic,
            'is_organic' => true,
        ]);
    }
}
