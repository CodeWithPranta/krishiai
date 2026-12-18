<?php

namespace Database\Factories;

use App\Models\SiteSetting;
use App\SettingGroup;
use App\SettingType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group' => SettingGroup::General,
            'key' => fake()->unique()->slug(2),
            'value' => fake()->sentence(),
            'type' => SettingType::Text,
        ];
    }
}
