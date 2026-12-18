<?php

namespace Database\Factories;

use App\Models\ListingCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ListingCategory>
 */
class ListingCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name, '_'),
            'name_en' => Str::title($name),
            'name_bn' => $name,
            'emoji' => fake()->randomElement(['📦', '🌾', '🥬']),
            'sort_order' => fake()->numberBetween(0, 100),
            'is_active' => true,
        ];
    }

    /**
     * Hide the category from public category lists and new listings.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
