<?php

namespace Database\Factories;

use App\ListingModeration;
use App\ListingStatus;
use App\Models\MarketplaceListing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketplaceListing>
 */
class MarketplaceListingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => UserFactory::new(),
            'title_bn' => fake()->sentence(3),
            'title_en' => fake()->sentence(3),
            'category' => fake()->randomElement([
                'poultry_livestock',
                'fish_shrimp',
                'molasses_sap',
                'jute_rope_craft',
                'crops_vegetables',
                'seeds_saplings',
                'other',
            ]),
            'description_bn' => fake()->paragraph(),
            'expected_price' => fake()->randomFloat(2, 50, 5000),
            'unit' => fake()->randomElement(['kg', 'piece', 'pair', 'liter', 'bundle']),
            'contact_phone' => '+8801'.fake()->numerify('XXXXXXXXX'),
            'status' => ListingStatus::Available,
            'moderation_status' => ListingModeration::Approved,
        ];
    }

    /**
     * Indicate that the listing is waiting for admin approval.
     */
    public function pending(): static
    {
        return $this->state(fn (): array => [
            'moderation_status' => ListingModeration::Pending,
        ]);
    }
}
