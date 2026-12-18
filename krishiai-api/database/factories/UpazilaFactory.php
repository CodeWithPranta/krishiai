<?php

namespace Database\Factories;

use App\Models\Upazila;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Upazila>
 */
class UpazilaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city();

        return [
            'district_id' => DistrictFactory::new(),
            'name_en' => $name,
            'name_bn' => $name,
        ];
    }
}
