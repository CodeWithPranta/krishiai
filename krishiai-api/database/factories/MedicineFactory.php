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

    /**
     * Indicate that the entry is a seed variety.
     */
    public function seed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'brand_name' => 'রোপণ হাইব্রিড মরিচ',
            'generic_name' => 'হাইব্রিড মরিচ বীজ',
            'variety' => 'হাইব্রিড মরিচ',
            'company_name' => 'Square',
            'origin' => 'ভারত',
            'category' => MedicineCategory::Seed,
            'target_crops' => 'মরিচ (Chilli)',
            'target_diseases' => 'রোগমুক্ত প্রত্যয়িত বীজ',
            'dosage_bn' => 'প্রতি একরে ৮০-১০০ গ্রাম',
            'dosage_en' => '80-100 g per acre',
            'application_method_bn' => 'বপন বা চারা রোপণ করে চাষ করুন।',
            'application_method_en' => 'Sow directly or transplant seedlings.',
            'features_bn' => 'ফল ৭-৮ সে.মি.; ৬০-৬৫ দিনে ফসল।',
            'features_en' => 'Fruit 7-8 cm; harvest in 60-65 days.',
        ]);
    }
}
